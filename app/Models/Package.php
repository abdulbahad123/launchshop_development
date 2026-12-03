<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    public $table = "packages";

    protected $fillable = [
        'title',
        'slug',
        'price',
        'renewal_price',
        'term',
        'featured',
        'recommended',
        'icon',
        'is_trial',
        'trial_days',
        'post_limit',
        'product_limit',
        'categories_limit',
        'subcategories_limit',
        'order_limit',
        'coupon_limit',
        'language_limit',
        'number_of_custom_page',
        'status',
        'features',
        'meta_keywords',
        'meta_description',
        'ai_engine',
        'ai_token_limit',
        'ai_image_limit'
    ];

    public static function ensureMonthlyPremiumExists(): void
    {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('packages')) {
                return;
            }

            // 1. Rename 'Free .in Domain' to 'Free .com Domain' in package_features if exists
            if (\Illuminate\Support\Facades\Schema::hasTable('package_features')) {
                \Illuminate\Support\Facades\DB::table('package_features')
                    ->where('name', 'Free .in Domain')
                    ->orWhere('keyword', 'Free .in Domain')
                    ->update([
                        'name' => 'Free .com Domain',
                        'keyword' => 'Free .com Domain',
                        'updated_at' => now(),
                    ]);
            }

            // 2. Rename in existing packages' features JSON
            $packagesWithIn = self::where('features', 'like', '%Free .in Domain%')->get();
            foreach ($packagesWithIn as $pkg) {
                $feats = json_decode($pkg->features, true) ?: [];
                $updated = false;
                foreach ($feats as $k => $f) {
                    if ($f === 'Free .in Domain') {
                        $feats[$k] = 'Free .com Domain';
                        $updated = true;
                    }
                }
                if ($updated) {
                    $pkg->features = json_encode(array_values($feats));
                    $pkg->save();
                }
            }

            // 3. Ensure Monthly Premium package exists (price: 799, all features except Custom Domain and Free Domain)
            $existing = self::where('title', 'Premium')->where('term', 'monthly')->first();
            if (!$existing) {
                $premiumMonthlyFeatures = [
                    "Subdomain",
                    "QR Builder",
                    "Blog",
                    "Custom Page",
                    "Google Login",
                    "Google Analytics",
                    "Facebook Pixel",
                    "Google Recaptcha",
                    "WhatsApp Chat Button",
                    "Tawk to",
                    "Disqus",
                    "Advanced Report Admin Panel",
                    "Mail Notifications",
                    "Push Notification Updates",
                    "Wishlist Features",
                    "Themes",
                    "New Themes",
                    "GST Billing",
                    "Offline Payment Options",
                    "Bank Transfer Integrations",
                    "Phonepe Payment Options",
                    "Razor Pay Payment Integration",
                    "Inventory management",
                    "Product Individual Reports",
                    "Orders Individual Reports",
                    "Shipping Integration",
                    "Order Tracking Feature",
                    "Good Customer Support",
                    "Priority WhatsApp Support",
                    "24/7 Call Support",
                    "Staff Accounts",
                    "Staff Management",
                    "Bulk_Product_Upload",
                    "App_Install_Feature",
                    "Unlimited Customers",
                    "Pwt Feature",
                    "Push Notification",
                    "Contact",
                    "Footer Mail",
                    "Profile Listing"
                ];

                self::create([
                    'title' => 'Premium',
                    'slug' => 'premium-monthly',
                    'price' => 799,
                    'term' => 'monthly',
                    'featured' => '1',
                    'recommended' => '0',
                    'icon' => 'fas fa-crown',
                    'is_trial' => '0',
                    'trial_days' => 0,
                    'post_limit' => 999999,
                    'product_limit' => 999,
                    'categories_limit' => 150,
                    'subcategories_limit' => 150,
                    'order_limit' => 999999,
                    'coupon_limit' => 150,
                    'language_limit' => 4,
                    'number_of_custom_page' => 40,
                    'status' => '1',
                    'features' => json_encode($premiumMonthlyFeatures),
                ]);
            }

            // 4. Ensure package_features for Coupon limit has limit_key = 'coupon_limit'
            if (\Illuminate\Support\Facades\Schema::hasTable('package_features')) {
                \Illuminate\Support\Facades\DB::table('package_features')
                    ->where(function ($q) {
                        $q->where('keyword', 'Coupon code')
                          ->orWhere('name', 'like', '%Coupon%');
                    })
                    ->update([
                        'limit_key' => 'coupon_limit',
                        'type' => 'standard',
                        'updated_at' => now(),
                    ]);
            }

            // 5. Ensure packages have reasonable default coupon_limits if null or 0
            self::where('title', 'Basic')->where(function ($q) {
                $q->whereNull('coupon_limit')->orWhere('coupon_limit', 0);
            })->update(['coupon_limit' => 10]);

            self::where('title', 'Standard')->where(function ($q) {
                $q->whereNull('coupon_limit')->orWhere('coupon_limit', 0);
            })->update(['coupon_limit' => 50]);

            self::where('title', 'Premium')->where(function ($q) {
                $q->whereNull('coupon_limit')->orWhere('coupon_limit', 0);
            })->update(['coupon_limit' => 150]);
        } catch (\Throwable $e) {
            // Non-blocking
        }
    }

    private static bool $renewalSchemaChecked = false;

    /**
     * Ensure the packages table has the renewal_price column and default renewal prices seeded.
     */
    public static function ensureRenewalPricingSchema(): void
    {
        if (self::$renewalSchemaChecked) {
            return;
        }
        self::$renewalSchemaChecked = true;

        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('packages')) {
                return;
            }

            if (!\Illuminate\Support\Facades\Schema::hasColumn('packages', 'renewal_price')) {
                \Illuminate\Support\Facades\Schema::table('packages', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->decimal('renewal_price', 10, 2)->nullable()->after('price');
                });
            }

            \Illuminate\Support\Facades\DB::table('packages')
                ->whereRaw('LOWER(term) = ?', ['yearly'])
                ->whereRaw('LOWER(title) LIKE ?', ['%standard%'])
                ->whereNull('renewal_price')
                ->update(['renewal_price' => 2999.00]);

            \Illuminate\Support\Facades\DB::table('packages')
                ->whereRaw('LOWER(term) = ?', ['yearly'])
                ->whereRaw('LOWER(title) LIKE ?', ['%premium%'])
                ->whereNull('renewal_price')
                ->update(['renewal_price' => 4500.00]);
        } catch (\Throwable $e) {
            // Non-blocking
        }
    }

    /**
     * Resolve the package's renewal price (falling back to 1st-year price if no separate renewal rate is configured).
     */
    public function effectiveRenewalPrice(): float
    {
        if ($this->renewal_price !== null && $this->renewal_price !== '' && is_numeric($this->renewal_price)) {
            return round((float) $this->renewal_price, 2);
        }

        $title = strtolower(trim((string) ($this->title ?? '')));
        $term = strtolower(trim((string) ($this->term ?? '')));

        if ($term === 'yearly') {
            if (str_contains($title, 'standard')) {
                return 2999.00;
            }
            if (str_contains($title, 'premium')) {
                return 4500.00;
            }
        }

        return round((float) ($this->price ?? 0), 2);
    }

    /**
     * Determine whether this package renews at a strictly lower rate than its 1st-year signup price.
     */
    public function hasLowerRenewalPrice(): bool
    {
        $firstYear = round((float) ($this->price ?? 0), 2);
        $renewal = $this->effectiveRenewalPrice();

        return $firstYear > 0 && $renewal > 0 && $renewal < $firstYear;
    }

    /**
     * Check if the given user already had a paid non-trial membership for this package (eligible for renewal rate).
     */
    public function isRenewalEligibleForUser(?int $userId): bool
    {
        if (empty($userId)) {
            return false;
        }

        return Membership::query()
            ->where('user_id', $userId)
            ->where('package_id', $this->id)
            ->where('status', 1)
            ->where(function ($q) {
                $q->whereNull('is_trial')->orWhere('is_trial', 0);
            })
            ->where('price', '>', 0)
            ->whereYear('start_date', '<>', '9999')
            ->exists();
    }

    /**
     * Resolve authoritative renewal vs 1st-year pricing and any prorated yearly upgrade discount for a user.
     */
    public static function resolveCheckoutPricingForUser(
        self $targetPackage,
        int $userId,
        ?Membership $activeMembership = null,
        ?self $previousPackage = null
    ): array {
        $firstYearPrice = round((float) ($targetPackage->price ?? 0), 2);
        $renewalPrice = $targetPackage->effectiveRenewalPrice();
        $isRenewal = $targetPackage->isRenewalEligibleForUser($userId);

        $basePrice = $isRenewal ? $renewalPrice : $firstYearPrice;
        $discount = 0.0;
        $finalPrice = $basePrice;

        if (
            !is_null($activeMembership) &&
            !is_null($previousPackage) &&
            strtolower((string) $previousPackage->term) === 'yearly' &&
            strtolower((string) $targetPackage->term) === 'yearly' &&
            (int) $previousPackage->id !== (int) $targetPackage->id &&
            (int) ($activeMembership->is_trial ?? 0) !== 1 &&
            floatval($activeMembership->price) > 0
        ) {
            $startDate = \Carbon\Carbon::parse($activeMembership->start_date);
            $expireDate = \Carbon\Carbon::parse($activeMembership->expire_date);
            $totalDays = $startDate->diffInDays($expireDate) + 1;
            if ($totalDays <= 0) {
                $totalDays = 365;
            }

            $dailyRate = floatval($activeMembership->price) / $totalDays;
            $today = \Carbon\Carbon::today();
            if ($today->lt($expireDate)) {
                $remainingDays = $today->diffInDays($expireDate);
                $calculatedDiscount = $dailyRate * $remainingDays;
                $discount = round(min($calculatedDiscount, $basePrice), 2);
                $finalPrice = max(0.0, round($basePrice - $discount, 2));
            }
        }

        return [
            'is_renewal'       => $isRenewal,
            'first_year_price' => $firstYearPrice,
            'renewal_price'    => $renewalPrice,
            'base_price'       => $basePrice,
            'discount'         => $discount,
            'final_price'      => $finalPrice,
        ];
    }

    public function memberships()
    {
        return $this->hasMany('App\Models\Membership');
    }
}
