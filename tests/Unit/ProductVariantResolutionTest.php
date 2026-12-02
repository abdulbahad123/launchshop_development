<?php

namespace Tests\Unit;

use App\Models\User\ProductVariantOption;
use App\Models\User\ProductVariantOptionContent;
use App\Models\User\ProductVariation;
use App\Models\User\ProductVariationContent;
use App\Models\VariantContent;
use App\Models\VariantOptionContent;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\TestCase;

class ProductVariantResolutionTest extends TestCase
{
    private static bool $schemaBooted = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (!self::$schemaBooted) {
            $capsule = new Capsule();
            $capsule->addConnection([
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ]);
            $capsule->setAsGlobal();
            $capsule->bootEloquent();

            $schema = $capsule->schema();

            $schema->create('variant_contents', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('variant_id')->nullable();
                $table->unsignedInteger('user_id')->nullable();
                $table->unsignedInteger('language_id')->nullable();
                $table->string('name')->nullable();
                $table->timestamps();
            });

            $schema->create('variant_option_contents', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('variant_id')->nullable();
                $table->unsignedInteger('variant_option_id')->nullable();
                $table->unsignedInteger('user_id')->nullable();
                $table->unsignedInteger('language_id')->nullable();
                $table->integer('index_key')->nullable();
                $table->string('option_name')->nullable();
                $table->string('color_code')->nullable();
                $table->timestamps();
            });

            $schema->create('product_variations', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id')->nullable();
                $table->unsignedInteger('item_id');
                $table->string('unique_id')->nullable();
                $table->timestamps();
            });

            $schema->create('product_variation_contents', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id')->nullable();
                $table->unsignedInteger('item_id')->nullable();
                $table->unsignedInteger('product_variation_id');
                $table->unsignedInteger('language_id')->nullable();
                $table->string('variation_name')->nullable();
                $table->timestamps();
            });

            $schema->create('product_variant_options', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('product_variation_id');
                $table->unsignedInteger('user_id')->nullable();
                $table->unsignedInteger('item_id')->nullable();
                $table->string('unique_id')->nullable();
                $table->decimal('price', 10, 2)->default(0);
                $table->integer('stock')->default(0);
                $table->timestamps();
            });

            $schema->create('product_variant_option_contents', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('product_variant_option_id');
                $table->unsignedInteger('user_id')->nullable();
                $table->unsignedInteger('item_id')->nullable();
                $table->unsignedInteger('language_id')->nullable();
                $table->string('option_name')->nullable();
                $table->timestamps();
            });

            self::$schemaBooted = true;
        }

        Capsule::table('product_variant_option_contents')->delete();
        Capsule::table('product_variant_options')->delete();
        Capsule::table('product_variation_contents')->delete();
        Capsule::table('product_variations')->delete();
        Capsule::table('variant_option_contents')->delete();
        Capsule::table('variant_contents')->delete();
    }

    public function testOrphanedNumericVariationsAreIgnoredEverywhere(): void
    {
        $pv = new ProductVariation();
        $pv->user_id = 10;
        $pv->item_id = 500;
        $pv->save();

        ProductVariationContent::create([
            'user_id' => 10,
            'item_id' => 500,
            'product_variation_id' => $pv->id,
            'language_id' => 1,
            'variation_name' => '99',
        ]);

        foreach ([419, 420, 425] as $missingOptionId) {
            $opt = ProductVariantOption::create([
                'product_variation_id' => $pv->id,
                'item_id' => 500,
                'price' => 100,
                'stock' => 5,
            ]);

            ProductVariantOptionContent::create([
                'product_variant_option_id' => $opt->id,
                'item_id' => 500,
                'language_id' => 1,
                'option_name' => (string) $missingOptionId,
            ]);
        }

        $this->assertSame([], getProductVariantGroups(500, 1));
        $this->assertSame(0, check_variation(500));
        $this->assertSame(['has_variation' => 'no', 'stock' => 'no'], VariationStock(500));
    }

    public function testCrossTenantVariantIdsDoNotLeak(): void
    {
        $otherVc = VariantContent::create([
            'variant_id' => 1,
            'user_id' => 999,
            'language_id' => 1,
            'name' => 'LeakedColor',
        ]);
        $otherVoc = VariantOptionContent::create([
            'variant_id' => 1,
            'variant_option_id' => 1,
            'user_id' => 999,
            'language_id' => 1,
            'index_key' => 0,
            'option_name' => 'LeakedRed',
        ]);

        $pv = ProductVariation::create(['user_id' => 10, 'item_id' => 501]);
        ProductVariationContent::create([
            'user_id' => 10,
            'item_id' => 501,
            'product_variation_id' => $pv->id,
            'language_id' => 1,
            'variation_name' => (string) $otherVc->id,
        ]);

        $opt = ProductVariantOption::create([
            'product_variation_id' => $pv->id,
            'item_id' => 501,
            'price' => 50,
            'stock' => 3,
        ]);
        ProductVariantOptionContent::create([
            'product_variant_option_id' => $opt->id,
            'item_id' => 501,
            'language_id' => 1,
            'option_name' => (string) $otherVoc->id,
        ]);

        $this->assertSame([], getProductVariantGroups(501, 1));
        $this->assertSame(0, check_variation(501));
    }

    public function testValidVariationsResolveAndFilterOutPartiallyOrphanedOptions(): void
    {
        $vcEn = VariantContent::create([
            'variant_id' => 2,
            'user_id' => 10,
            'language_id' => 1,
            'name' => 'Size',
        ]);
        $vocM = VariantOptionContent::create([
            'variant_id' => 2,
            'variant_option_id' => 10,
            'user_id' => 10,
            'language_id' => 1,
            'index_key' => 0,
            'option_name' => 'M',
        ]);
        $voc32 = VariantOptionContent::create([
            'variant_id' => 2,
            'variant_option_id' => 11,
            'user_id' => 10,
            'language_id' => 1,
            'index_key' => 1,
            'option_name' => '32',
        ]);

        $pv = ProductVariation::create(['user_id' => 10, 'item_id' => 502]);
        ProductVariationContent::create([
            'user_id' => 10,
            'item_id' => 502,
            'product_variation_id' => $pv->id,
            'language_id' => 1,
            'variation_name' => (string) $vcEn->id,
        ]);

        foreach ([$vocM->id, 99999, $voc32->id] as $optRef) {
            $opt = ProductVariantOption::create([
                'product_variation_id' => $pv->id,
                'item_id' => 502,
                'price' => 10,
                'stock' => 4,
            ]);
            ProductVariantOptionContent::create([
                'product_variant_option_id' => $opt->id,
                'item_id' => 502,
                'language_id' => 1,
                'option_name' => (string) $optRef,
            ]);
        }

        $groups = getProductVariantGroups(502, 1);

        $this->assertCount(1, $groups);
        $this->assertSame('Size', $groups[0]['label']);
        $this->assertCount(2, $groups[0]['options']);
        $this->assertSame('M', $groups[0]['options'][0]['label']);
        $this->assertSame('32', $groups[0]['options'][1]['label']);
        $this->assertSame(1, check_variation(502));
        $this->assertSame(['has_variation' => 'yes', 'stock' => 'yes'], VariationStock(502));
    }

    public function testFallbackResolvesAcrossMultipleLanguageRowsVariantIdsAndNullOwners(): void
    {
        $vc = VariantContent::create([
            'variant_id' => 77,
            'user_id' => 12,
            'language_id' => 2,
            'name' => 'Storage',
        ]);
        $voc = VariantOptionContent::create([
            'variant_id' => 77,
            'variant_option_id' => 88,
            'user_id' => null,
            'language_id' => 2,
            'index_key' => 0,
            'option_name' => '128GB',
        ]);

        // Variation 1 has an orphaned language 1 row before valid variant_id ref on language 2
        $pv1 = ProductVariation::create(['user_id' => 12, 'item_id' => 503]);
        ProductVariationContent::create([
            'user_id' => 12,
            'item_id' => 503,
            'product_variation_id' => $pv1->id,
            'language_id' => 1,
            'variation_name' => '99998',
        ]);
        ProductVariationContent::create([
            'user_id' => 12,
            'item_id' => 503,
            'product_variation_id' => $pv1->id,
            'language_id' => 2,
            'variation_name' => (string) $vc->variant_id,
        ]);

        $opt1 = ProductVariantOption::create([
            'product_variation_id' => $pv1->id,
            'item_id' => 503,
            'price' => 150,
            'stock' => 7,
        ]);
        ProductVariantOptionContent::create([
            'product_variant_option_id' => $opt1->id,
            'item_id' => 503,
            'language_id' => 1,
            'option_name' => '99997',
        ]);
        ProductVariantOptionContent::create([
            'product_variant_option_id' => $opt1->id,
            'item_id' => 503,
            'language_id' => 2,
            'option_name' => (string) $voc->variant_option_id,
        ]);

        $groups = getProductVariantGroups(503, 1);

        $this->assertCount(1, $groups);
        $this->assertSame('Storage', $groups[0]['label']);
        $this->assertCount(1, $groups[0]['options']);
        $this->assertSame('128GB', $groups[0]['options'][0]['label']);
        $this->assertSame(1, check_variation(503));
        $this->assertSame(['has_variation' => 'yes', 'stock' => 'yes'], VariationStock(503));
    }
}

