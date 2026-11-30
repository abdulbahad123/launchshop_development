<?php

namespace Tests\Unit;

use App\Models\CustomPackageSetting;
use PHPUnit\Framework\TestCase;

class CustomPackageSettingTest extends TestCase
{
    public function testDefaultPricingLabelsAndEnterpriseCopy(): void
    {
        $defaults = CustomPackageSetting::defaultData();

        $this->assertSame('Custom Web Development', $defaults['enterprise_price']);
        $this->assertSame('Mobile App Development', $defaults['enterprise_billing_note']);
        $this->assertSame('FULL ECOMMERCE', $defaults['enterprise_badge_text']);
        $this->assertSame('RECOMMENDED', $defaults['standard_badge_text']);
        $this->assertSame('BEST VALUE', $defaults['premium_badge_text']);
        $this->assertSame('Trusted by Ecommerce Sellers', $defaults['standard_trust_text']);
        $this->assertSame('Trusted by High-Growth Brands', $defaults['premium_trust_text']);
        $this->assertSame('10-Days Money Back Guarantee', $defaults['trust_guarantee_title']);
        $this->assertSame('T&C Applied', $defaults['trust_guarantee_subtext']);
    }

    public function testDynamicPricingAndTrustColumnsAreFillable(): void
    {
        $model = new CustomPackageSetting();
        $fillable = $model->getFillable();

        foreach ([
            'enterprise_badge_text',
            'enterprise_trust_text',
            'standard_badge_text',
            'standard_trust_text',
            'premium_badge_text',
            'premium_trust_text',
            'trust_guarantee_title',
            'trust_guarantee_subtext',
            'trust_billing_title',
            'trust_billing_subtext',
            'trust_security_title',
            'trust_security_subtext',
        ] as $field) {
            $this->assertContains($field, $fillable, "Missing fillable field: {$field}");
        }
    }
}

