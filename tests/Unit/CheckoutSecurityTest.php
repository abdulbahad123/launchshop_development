<?php

namespace Tests\Unit;

use App\Http\Helpers\UserPermissionHelper;
use App\Models\Package;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class CheckoutSecurityTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function testResolveAuthoritativePackageTermsIgnoresTrialAndComputesYearlyExpiry(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 26));

        $package = new Package();
        $package->price = '7999.00';
        $package->term = 'yearly';
        $package->is_trial = '1';
        $package->trial_days = 14;

        $terms = UserPermissionHelper::resolveAuthoritativePackageTerms($package);

        $this->assertSame('regular', $terms['package_type']);
        $this->assertSame(0, $terms['trial_days']);
        $this->assertSame(7999.0, $terms['price']);
        $this->assertSame('26-11-2026', $terms['start_date']);
        $this->assertSame('26-11-2027', $terms['expire_date']);
    }

    public function testResolveAuthoritativePackageTermsHandlesMonthlyWeeklyDailyAndLifetime(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 26));

        $cases = [
            ['monthly', '26-12-2026'],
            ['weekly', '03-12-2026'],
            ['daily', '27-11-2026'],
            ['lifetime', Carbon::maxValue()->format('d-m-Y')],
        ];

        foreach ($cases as [$term, $expectedExpire]) {
            $package = new Package();
            $package->price = 499.5;
            $package->term = $term;

            $terms = UserPermissionHelper::resolveAuthoritativePackageTerms($package);

            $this->assertSame('regular', $terms['package_type']);
            $this->assertSame(0, $terms['trial_days']);
            $this->assertSame(499.5, $terms['price']);
            $this->assertSame($expectedExpire, $terms['expire_date'], "Failed expiry assertion for term {$term}");
        }
    }

    public function testResolveOnlineGatewayKeywordMapsKnownAndUnknownMethods(): void
    {
        $this->assertSame('razorpay', UserPermissionHelper::resolveOnlineGatewayKeyword('Razorpay'));
        $this->assertSame('paytabs', UserPermissionHelper::resolveOnlineGatewayKeyword('Paytabs'));
        $this->assertSame('phonepe', UserPermissionHelper::resolveOnlineGatewayKeyword('Phonepe'));
        $this->assertSame('yoco', UserPermissionHelper::resolveOnlineGatewayKeyword('Yoco'));
        $this->assertSame('xendit', UserPermissionHelper::resolveOnlineGatewayKeyword('Xendit'));
        $this->assertSame('perfect_money', UserPermissionHelper::resolveOnlineGatewayKeyword('Perfect money'));
        $this->assertSame('mollie', UserPermissionHelper::resolveOnlineGatewayKeyword('Mollie Payment'));
        $this->assertNull(UserPermissionHelper::resolveOnlineGatewayKeyword(null));
        $this->assertNull(UserPermissionHelper::resolveOnlineGatewayKeyword('UnknownFakeGateway'));
    }
}

