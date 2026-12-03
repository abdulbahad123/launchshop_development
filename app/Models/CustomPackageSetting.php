<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class CustomPackageSetting extends Model
{
    protected $table = 'custom_package_settings';

    protected $fillable = [
        'enterprise_status',
        'enterprise_title',
        'enterprise_subtitle',
        'enterprise_price',
        'enterprise_billing_note',
        'enterprise_features',
        'enterprise_button_text',
        'enterprise_button_url',
        'enterprise_whatsapp_number',
        'enterprise_whatsapp_message',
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
        'most_popular_status',
        'most_popular_title',
        'most_popular_desc',
        'most_people_choice_status',
        'most_people_choice_title',
        'most_people_choice_desc',
    ];

    private static bool $schemaChecked = false;

    public static function getSettings(): self
    {
        self::ensureTableExists();

        $setting = null;
        try {
            $setting = self::first();
        } catch (\Throwable $e) {}

        if (!$setting) {
            try {
                $setting = self::create(self::defaultData());
            } catch (\Throwable $e) {
                $setting = new self(self::defaultData());
            }
        }

        return $setting;
    }

    public static function defaultData(): array
    {
        return [
            'enterprise_status' => 1,
            'enterprise_title' => 'Enterprise',
            'enterprise_subtitle' => 'Full customization & workflow automations tailored professionally to scale your brand.',
            'enterprise_price' => 'Custom Web Development',
            'enterprise_billing_note' => 'Mobile App Development',
            'enterprise_features' => "Free Domain\nEverything in Premium\nUnlimited Staff Accounts\nDedicated Account Manager\nCustom Integrations\nSLA & Uptime Guarantee\nPriority 24/7 Support",
            'enterprise_button_text' => 'Talk to Sales',
            'enterprise_button_url' => '/contact',
            'enterprise_whatsapp_number' => '917200770351',
            'enterprise_whatsapp_message' => 'Hi, I want to enquire about the Enterprise Plan for LaunchShop.',
            'enterprise_badge_text' => 'FULL ECOMMERCE',
            'enterprise_trust_text' => 'Custom Architecture & Dedicated Support',
            'standard_badge_text' => 'RECOMMENDED',
            'standard_trust_text' => 'Trusted by Ecommerce Sellers',
            'premium_badge_text' => 'BEST VALUE',
            'premium_trust_text' => 'Trusted by High-Growth Brands',
            'trust_guarantee_title' => '10-Days Money Back Guarantee',
            'trust_guarantee_subtext' => 'T&C Applied',
            'trust_billing_title' => 'Transparent Annual Billing',
            'trust_billing_subtext' => 'No hidden charges or transaction fees',
            'trust_security_title' => 'Secure Checkout',
            'trust_security_subtext' => 'Your store and customer data stay protected',
            'most_popular_status' => 1,
            'most_popular_title' => 'Most Popular',
            'most_popular_desc' => 'Ideal balance for growing businesses with all essential tools.',
            'most_people_choice_status' => 1,
            'most_people_choice_title' => 'Most People Choice',
            'most_people_choice_desc' => 'Best value with all premium features and a free domain.',
        ];
    }

    public static function ensureTableExists(): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        try {
            if (!Schema::hasTable('custom_package_settings')) {
                Schema::create('custom_package_settings', function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->tinyInteger('enterprise_status')->default(1);
                    $table->string('enterprise_title')->nullable()->default('Enterprise');
                    $table->string('enterprise_subtitle')->nullable()->default('Tailored yearly SLA, custom integrations, and dedicated account onboarding.');
                    $table->string('enterprise_price')->nullable()->default('Custom Web Development');
                    $table->string('enterprise_billing_note')->nullable()->default('Mobile App Development');
                    $table->text('enterprise_features')->nullable();
                    $table->string('enterprise_button_text')->nullable()->default('Talk to Sales');
                    $table->string('enterprise_button_url')->nullable()->default('/contact');
                    $table->string('enterprise_whatsapp_number')->nullable()->default('917200770351');
                    $table->text('enterprise_whatsapp_message')->nullable();
                    $table->string('enterprise_badge_text')->nullable()->default('FULL ECOMMERCE');
                    $table->string('enterprise_trust_text')->nullable()->default('Custom Architecture & Dedicated Support');
                    $table->string('standard_badge_text')->nullable()->default('RECOMMENDED');
                    $table->string('standard_trust_text')->nullable()->default('Trusted by Ecommerce Sellers');
                    $table->string('premium_badge_text')->nullable()->default('BEST VALUE');
                    $table->string('premium_trust_text')->nullable()->default('Trusted by High-Growth Brands');
                    $table->string('trust_guarantee_title')->nullable()->default('10-Days Money Back Guarantee');
                    $table->string('trust_guarantee_subtext')->nullable()->default('T&C Applied');
                    $table->string('trust_billing_title')->nullable()->default('Transparent Annual Billing');
                    $table->string('trust_billing_subtext')->nullable()->default('No hidden charges or transaction fees');
                    $table->string('trust_security_title')->nullable()->default('Secure Checkout');
                    $table->string('trust_security_subtext')->nullable()->default('Your store and customer data stay protected');
                    $table->tinyInteger('most_popular_status')->default(1);
                    $table->string('most_popular_title')->nullable()->default('Most Popular');
                    $table->text('most_popular_desc')->nullable();
                    $table->tinyInteger('most_people_choice_status')->default(1);
                    $table->string('most_people_choice_title')->nullable()->default('Most People Choice');
                    $table->text('most_people_choice_desc')->nullable();
                    $table->timestamps();
                });
                return;
            }

            $extraColumns = [
                'enterprise_badge_text' => 'FULL ECOMMERCE',
                'enterprise_trust_text' => 'Custom Architecture & Dedicated Support',
                'standard_badge_text' => 'RECOMMENDED',
                'standard_trust_text' => 'Trusted by Ecommerce Sellers',
                'premium_badge_text' => 'BEST VALUE',
                'premium_trust_text' => 'Trusted by High-Growth Brands',
                'trust_guarantee_title' => '10-Days Money Back Guarantee',
                'trust_guarantee_subtext' => 'T&C Applied',
                'trust_billing_title' => 'Transparent Annual Billing',
                'trust_billing_subtext' => 'No hidden charges or transaction fees',
                'trust_security_title' => 'Secure Checkout',
                'trust_security_subtext' => 'Your store and customer data stay protected',
            ];

            $isFirstBadgeUpgrade = !Schema::hasColumn('custom_package_settings', 'enterprise_badge_text');
            $missing = array_filter(
                $extraColumns,
                fn($default, $col) => !Schema::hasColumn('custom_package_settings', $col),
                ARRAY_FILTER_USE_BOTH
            );

            if (!empty($missing)) {
                Schema::table('custom_package_settings', function (Blueprint $table) use ($missing) {
                    foreach ($missing as $col => $default) {
                        $table->string($col)->nullable()->default($default);
                    }
                });
            }

            if ($isFirstBadgeUpgrade) {
                self::whereIn('enterprise_price', ['Custom', 'Custom Development', ''])
                    ->orWhereNull('enterprise_price')
                    ->update(['enterprise_price' => 'Custom Web Development']);
                self::whereIn('enterprise_billing_note', ['Tailored to your needs', 'Tailored Annual Quote', ''])
                    ->orWhereNull('enterprise_billing_note')
                    ->update(['enterprise_billing_note' => 'Mobile App Development']);
                self::whereIn('enterprise_subtitle', ['Kickstart Your E-commerce Business.', 'Tailored yearly SLA, custom integrations, and dedicated account onboarding.', ''])
                    ->orWhereNull('enterprise_subtitle')
                    ->update(['enterprise_subtitle' => 'Full customization & workflow automations tailored professionally to scale your brand.']);
            }

            if (!Schema::hasColumn('custom_package_settings', 'copy_rev')) {
                Schema::table('custom_package_settings', function (Blueprint $table) {
                    $table->tinyInteger('copy_rev')->default(1);
                });
                self::whereIn('enterprise_price', ['Custom', 'Custom Development', ''])
                    ->orWhereNull('enterprise_price')
                    ->update(['enterprise_price' => 'Custom Web Development']);
            }
        } catch (\Throwable $e) {}
    }

    public function getWhatsAppUrl(): string
    {
        $rawNum = $this->enterprise_whatsapp_number ?: '917200770351';
        $cleanNum = preg_replace('/[^0-9]/', '', $rawNum);
        if (strlen($cleanNum) === 10) {
            $cleanNum = '91' . $cleanNum;
        } elseif ($cleanNum === '') {
            $cleanNum = '917200770351';
        }
        $rawMsg = $this->enterprise_whatsapp_message ?: 'Hi, I want to enquire about the Enterprise Plan for LaunchShop.';
        return 'https://wa.me/' . $cleanNum . '?text=' . rawurlencode($rawMsg);
    }
}