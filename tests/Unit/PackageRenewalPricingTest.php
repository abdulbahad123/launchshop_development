<?php

namespace Tests\Unit;

use App\Http\Helpers\Uploader;
use App\Models\Membership;
use App\Models\Package;
use Carbon\Carbon;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

class PackageRenewalPricingTest extends TestCase
{
    private static bool $schemaBooted = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (!self::$schemaBooted) {
            $capsule = new Capsule();
            $capsule->addConnection([
                'driver'   => 'sqlite',
                'database' => ':memory:',
                'prefix'   => '',
            ]);
            $capsule->setAsGlobal();
            $capsule->bootEloquent();

            $schema = $capsule->schema();

            $schema->create('packages', function (Blueprint $table) {
                $table->increments('id');
                $table->string('title');
                $table->string('slug')->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->decimal('renewal_price', 10, 2)->nullable();
                $table->string('term')->default('yearly');
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });

            $schema->create('memberships', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('package_id');
                $table->decimal('price', 10, 2)->default(0);
                $table->tinyInteger('status')->default(1);
                $table->tinyInteger('is_trial')->default(0);
                $table->string('start_date')->nullable();
                $table->string('expire_date')->nullable();
                $table->timestamps();
            });

            self::$schemaBooted = true;
        }

        Capsule::table('memberships')->delete();
        Capsule::table('packages')->delete();
    }

    public function testEffectiveRenewalPriceAndLowerRenewalFlag(): void
    {
        $standard = Package::create([
            'title'         => 'Standard',
            'price'         => 3999,
            'renewal_price' => 2999,
            'term'          => 'yearly',
        ]);

        $standardFallback = Package::create([
            'title'         => 'Standard',
            'price'         => 3999,
            'renewal_price' => null,
            'term'          => 'yearly',
        ]);

        $premium = Package::create([
            'title'         => 'Premium',
            'price'         => 7999,
            'renewal_price' => 4500,
            'term'          => 'yearly',
        ]);

        $welcome = Package::create([
            'title'         => 'Basic',
            'price'         => 0,
            'renewal_price' => null,
            'term'          => 'yearly',
        ]);

        $this->assertSame(2999.0, $standard->effectiveRenewalPrice());
        $this->assertTrue($standard->hasLowerRenewalPrice());

        $this->assertSame(2999.0, $standardFallback->effectiveRenewalPrice());
        $this->assertTrue($standardFallback->hasLowerRenewalPrice());

        $this->assertSame(4500.0, $premium->effectiveRenewalPrice());
        $this->assertTrue($premium->hasLowerRenewalPrice());

        $this->assertSame(0.0, $welcome->effectiveRenewalPrice());
        $this->assertFalse($welcome->hasLowerRenewalPrice());
    }

    public function testCheckoutPricingChargesFirstYearToNewAndTrialUsersAndRenewalEveryYearToPaidUsers(): void
    {
        $standard = Package::create([
            'title'         => 'Standard',
            'price'         => 3999,
            'renewal_price' => 2999,
            'term'          => 'yearly',
        ]);

        $premium = Package::create([
            'title'         => 'Premium',
            'price'         => 7999,
            'renewal_price' => 4500,
            'term'          => 'yearly',
        ]);

        $welcome = Package::create([
            'title'         => 'Basic',
            'price'         => 0,
            'renewal_price' => null,
            'term'          => 'yearly',
        ]);

        // 1. Brand-new user pays 1st-year pricing
        $newPricing = Package::resolveCheckoutPricingForUser($standard, 101);
        $this->assertFalse($newPricing['is_renewal']);
        $this->assertSame(3999.0, $newPricing['base_price']);
        $this->assertSame(3999.0, $newPricing['final_price']);

        // 2. Trial user upgrading to Standard pays 1st-year price with no trial proration
        $trialMembership = Membership::create([
            'user_id'     => 102,
            'package_id'  => $standard->id,
            'price'       => 0,
            'status'      => 1,
            'is_trial'    => 1,
            'start_date'  => Carbon::today()->subDays(3)->toDateString(),
            'expire_date' => Carbon::today()->addDays(11)->toDateString(),
        ]);
        $trialUpgrade = Package::resolveCheckoutPricingForUser($standard, 102, $trialMembership, $standard);
        $this->assertFalse($trialUpgrade['is_renewal']);
        $this->assertSame(0.0, $trialUpgrade['discount']);
        $this->assertSame(3999.0, $trialUpgrade['final_price']);

        // 3. Paid Standard user extending same plan pays 2999 every year
        $paidStandard = Membership::create([
            'user_id'     => 103,
            'package_id'  => $standard->id,
            'price'       => 3999,
            'status'      => 1,
            'is_trial'    => 0,
            'start_date'  => Carbon::today()->subDays(350)->toDateString(),
            'expire_date' => Carbon::today()->addDays(14)->toDateString(),
        ]);
        $standardRenewal = Package::resolveCheckoutPricingForUser($standard, 103, $paidStandard, $standard);
        $this->assertTrue($standardRenewal['is_renewal']);
        $this->assertSame(2999.0, $standardRenewal['base_price']);
        $this->assertSame(2999.0, $standardRenewal['final_price']);

        // 4. Paid Standard user upgrading mid-year to Premium gets 1st-year Premium base minus prorated credit
        $upgradeToPremium = Package::resolveCheckoutPricingForUser($premium, 103, $paidStandard, $standard);
        $this->assertFalse($upgradeToPremium['is_renewal']);
        $this->assertSame(7999.0, $upgradeToPremium['base_price']);
        $this->assertGreaterThan(0.0, $upgradeToPremium['discount']);
        $this->assertLessThan(7999.0, $upgradeToPremium['final_price']);

        // 5. Paid Premium user (even after expiration) renewing Premium pays 4500 every year
        $expiredPremium = Membership::create([
            'user_id'     => 104,
            'package_id'  => $premium->id,
            'price'       => 7999,
            'status'      => 1,
            'is_trial'    => 0,
            'start_date'  => Carbon::today()->subDays(400)->toDateString(),
            'expire_date' => Carbon::today()->subDays(35)->toDateString(),
        ]);
        $premiumRenewal = Package::resolveCheckoutPricingForUser($premium, 104, null, null);
        $this->assertTrue($premiumRenewal['is_renewal']);
        $this->assertSame(4500.0, $premiumRenewal['base_price']);
        $this->assertSame(4500.0, $premiumRenewal['final_price']);
        $this->assertNotNull($expiredPremium->id);

        // 6. Welcome/trial user upgrading to Premium still starts at 1st-year 7999
        $welcomeMembership = Membership::create([
            'user_id'     => 105,
            'package_id'  => $welcome->id,
            'price'       => 0,
            'status'      => 1,
            'is_trial'    => 0,
            'start_date'  => Carbon::today()->subDays(10)->toDateString(),
            'expire_date' => Carbon::today()->addDays(355)->toDateString(),
        ]);
        $welcomeToPrem = Package::resolveCheckoutPricingForUser($premium, 105, $welcomeMembership, $welcome);
        $this->assertFalse($welcomeToPrem['is_renewal']);
        $this->assertSame(7999.0, $welcomeToPrem['final_price']);
    }

    public function testUploaderCropsOriginalImageCleanlyToWebpWithoutCanvasStripes(): void
    {
        if (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required for crop test.');
        }

        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'launchshop_crop_test_' . uniqid();
        @mkdir($tmpDir, 0775, true);
        $sourcePng = $tmpDir . DIRECTORY_SEPARATOR . 'source.png';

        try {
            // Create a 400x200 image: left 200px red, right 200px green
            $im = imagecreatetruecolor(400, 200);
            $red = imagecolorallocate($im, 220, 38, 38);
            $green = imagecolorallocate($im, 22, 163, 74);
            imagefilledrectangle($im, 0, 0, 199, 199, $red);
            imagefilledrectangle($im, 200, 0, 399, 199, $green);
            imagepng($im, $sourcePng);
            imagedestroy($im);

            $uploadedFile = new UploadedFile($sourcePng, 'source.png', 'image/png', null, true);
            $cropJson = json_encode(['x' => 200, 'y' => 0, 'width' => 200, 'height' => 200, 'rotate' => 0, 'scaleX' => 1, 'scaleY' => 1]);

            $savedName = Uploader::upload_cropped_webp($tmpDir, $uploadedFile, $cropJson, 'cropped_green', 600, 600, 90);
            $savedPath = $tmpDir . DIRECTORY_SEPARATOR . $savedName;

            $this->assertSame('cropped_green.webp', $savedName);
            $this->assertFileExists($savedPath);

            $webp = imagecreatefromwebp($savedPath);
            $this->assertNotFalse($webp);
            $this->assertSame(200, imagesx($webp));
            $this->assertSame(200, imagesy($webp));

            $centerColor = imagecolorsforindex($webp, imagecolorat($webp, 100, 100));
            $this->assertGreaterThan(130, $centerColor['green']);
            $this->assertLessThan(60, $centerColor['red']);
            imagedestroy($webp);
        } finally {
            foreach (glob($tmpDir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
                @unlink($f);
            }
            @rmdir($tmpDir);
        }
    }
}

