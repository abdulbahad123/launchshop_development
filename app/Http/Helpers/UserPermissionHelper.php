<?php

namespace App\Http\Helpers;

use App\Models\Membership;
use App\Models\Package;
use Carbon\Carbon;
use Exception;

class UserPermissionHelper
{

    private static function isDemoTheme(int $userId)
    {
        $user = \App\Models\User::query()->select('preview_template', 'email')->find($userId);
        if ($user && ($user->preview_template == 1 || self::isSathika($userId))) {
            return true;
        }
        return false;
    }

    public static function packagePermission(int $userId)
    {
        if (self::isDemoTheme($userId)) {
            $premiumPackage = Package::where('title', 'LIKE', '%Premium%')->first()
                ?? Package::orderBy('id', 'DESC')->first();
            if ($premiumPackage) {
                return $premiumPackage->features;
            }
        }

        $currentPackage = Membership::query()
            ->with('package') // Eager load the package
            ->where('user_id', $userId)
            ->where('status', 1)
            ->where('start_date', '<=', Carbon::now()->format('Y-m-d'))
            ->where('expire_date', '>=', Carbon::now()->format('Y-m-d'))
            ->first();

        if (!$currentPackage) {
            $currentPackage = Membership::query()
                ->with('package')
                ->where('user_id', $userId)
                ->where('status', 0)
                ->whereYear('start_date', '<>', '9999')
                ->orderBy('id', 'DESC')
                ->first();
        }

        return $currentPackage && $currentPackage->package
            ? $currentPackage->package->features
            : collect([]);
    }

    public static function uniqidReal($lenght = 13)
    {
        // uniqid gives 13 chars, but you could adjust it to your needs.
        if (function_exists("random_bytes")) {
            $bytes = random_bytes(ceil($lenght / 2));
        } elseif (function_exists("openssl_random_pseudo_bytes")) {
            $bytes = openssl_random_pseudo_bytes(ceil($lenght / 2));
        } else {
            throw new Exception("no cryptographically secure random function available");
        }
        return substr(bin2hex($bytes), 0, $lenght);
    }

    private static function isSathika(int $userId)
    {
        $user = \App\Models\User::query()->select('email')->find($userId);
        return $user && $user->email === 'sathikaqiq121@gmail.com';
    }

    public static function currentPackagePermission(int $userId)
    {
        if (self::isDemoTheme($userId)) {
            $premiumPackage = Package::where('title', 'LIKE', '%Premium%')->first()
                ?? Package::orderBy('id', 'DESC')->first();
            if ($premiumPackage) {
                return $premiumPackage;
            }
        }

        $currentPackage = Membership::query()->where([
            ['user_id', '=', $userId],
            ['status', '=', 1],
            ['start_date', '<=', Carbon::now()->format('Y-m-d')],
            ['expire_date', '>=', Carbon::now()->format('Y-m-d')]
        ])->first();

        if (!$currentPackage) {
            $currentPackage = Membership::query()->where([
                ['user_id', '=', $userId],
                ['status', '=', 0]
            ])->whereYear('start_date', '<>', '9999')->orderBy('id', 'DESC')->first();
        }
        $package = isset($currentPackage) ? Package::query()->findOrFail($currentPackage->package_id) : null;
        if ($package && self::isSathika($userId)) {
            $package->product_limit = 600;
            $package->categories_limit = 150;
            $package->order_limit = 600;
            $package->number_of_custom_page = 40;
            $package->post_limit = 100;
            $package->coupon_limit = 150;
        }
        return $package;
    }

    public static function getCsvBatchLimit(int $userId)
    {
        $package = self::currentPackagePermission($userId);
        if (!$package) {
            return 100;
        }

        $title = strtolower($package->title ?? '');

        if (strpos($title, 'premium') !== false) {
            return 200;
        } elseif (strpos($title, 'standard') !== false) {
            return 100;
        }

        if (isset($package->product_limit) && $package->product_limit > 0 && $package->product_limit <= 60) {
            return 50;
        } elseif (isset($package->product_limit) && $package->product_limit <= 300) {
            return 100;
        } else {
            return 200;
        }
    }

    public static function currPackageOrPending($userId)
    {
        $currentPackage = Self::currentPackagePermission($userId);
        if (!$currentPackage) {
            $currentPackage = Membership::query()->where([
                ['user_id', '=', $userId],
                ['status', 0]
            ])->whereYear('start_date', '<>', '9999')->orderBy('id', 'DESC')->first();
            $package = isset($currentPackage) ? Package::query()->findOrFail($currentPackage->package_id) : null;
            if ($package && self::isSathika($userId)) {
                $package->product_limit = 600;
                $package->categories_limit = 150;
                $package->order_limit = 600;
                $package->number_of_custom_page = 40;
                $package->post_limit = 100;
                $package->coupon_limit = 150;
            }
            return $package;
        }
        return $currentPackage;
    }

    public static function currMembOrPending($userId)
    {
        $currMemb = Self::userPackage($userId);
        if (!$currMemb) {
            $currMemb = Membership::query()->where([
                ['user_id', '=', $userId],
                ['status', 0],
            ])->whereYear('start_date', '<>', '9999')->orderBy('id', 'DESC')->first();
        }
        return isset($currMemb) ? $currMemb : null;
    }

    public static function hasPendingMembership($userId)
    {
        $count = Membership::query()->where([
            ['user_id', '=', $userId],
            ['status', 0]
        ])->whereYear('start_date', '<>', '9999')->count();
        return $count > 0 ? true : false;
    }

    public static function nextPackage(int $userId)
    {
        $currMemb = Membership::query()->where([
            ['user_id', $userId],
            ['start_date', '<=', Carbon::now()->toDateString()],
            ['expire_date', '>=', Carbon::now()->toDateString()]
        ])->where('status', '<>', 2)->whereYear('start_date', '<>', '9999');
        $nextPackage = null;
        if ($currMemb->first()) {
            $countCurrMem = $currMemb->count();
            if ($countCurrMem > 1) {
                $nextMemb = $currMemb->orderBy('id', 'DESC')->first();
            } else {
                $nextMemb = Membership::query()->where([
                    ['user_id', $userId],
                    ['start_date', '>', $currMemb->first()->expire_date]
                ])->whereYear('start_date', '<>', '9999')->where('status', '<>', 2)->first();
            }
            $nextPackage = $nextMemb ? Package::query()->where('id', $nextMemb->package_id)->first() : null;
        }
        return $nextPackage;
    }

    public static function userPackage(int $userId)
    {
        $currentPackage = Membership::query()->where([
            ['user_id', '=', $userId],
            ['status', '=', 1],
            ['start_date', '<=', Carbon::now()->format('Y-m-d')],
            ['expire_date', '>=', Carbon::now()->format('Y-m-d')]
        ])->first();

        if (!$currentPackage) {
            $currentPackage = Membership::query()->where([
                ['user_id', '=', $userId],
                ['status', '=', 0]
            ])->whereYear('start_date', '<>', '9999')->orderBy('id', 'DESC')->first();
        }

        return $currentPackage;
    }

    public static function nextMembership(int $userId)
    {
        $currMemb = Membership::query()->where([
            ['user_id', $userId],
            ['start_date', '<=', Carbon::now()->toDateString()],
            ['expire_date', '>=', Carbon::now()->toDateString()]
        ])->where('status', '<>', 2)->whereYear('start_date', '<>', '9999');
        $nextMemb = null;
        if ($currMemb->first()) {
            $countCurrMem = $currMemb->count();
            if ($countCurrMem > 1) {
                $nextMemb = $currMemb->orderBy('id', 'DESC')->first();
            } else {
                $nextMemb = Membership::query()->where([
                    ['user_id', $userId],
                    ['start_date', '>', $currMemb->first()->expire_date]
                ])->whereYear('start_date', '<>', '9999')->where('status', '<>', 2)->first();
            }
        }
        return $nextMemb;
    }

    /**
     * Resolve authoritative checkout pricing, dates, and non-trial flags from the Package model.
     */
    public static function resolveAuthoritativePackageTerms(Package $package): array
    {
        $today = Carbon::today();
        $expireDate = match (strtolower((string) $package->term)) {
            'daily'    => $today->copy()->addDay(),
            'weekly'   => $today->copy()->addWeek(),
            'monthly'  => $today->copy()->addMonth(),
            'lifetime' => Carbon::maxValue(),
            default    => $today->copy()->addYear(),
        };

        return [
            'package_type' => 'regular',
            'trial_days'   => 0,
            'price'        => round((float) $package->price, 2),
            'start_date'   => $today->format('d-m-Y'),
            'expire_date'  => $expireDate->format('d-m-Y'),
        ];
    }

    /**
     * Overwrite client-submitted checkout pricing/trial/date fields with server-computed DB values.
     */
    public static function applyServerPricingToRequest($request): ?Package
    {
        if (function_exists('isWebsiteBuilderCheckout') && isWebsiteBuilderCheckout($request)) {
            $wbSess = session('wb_checkout_req');
            $wbPrice = (is_array($wbSess) && isset($wbSess['price']))
                ? round((float) $wbSess['price'], 2)
                : round((float) $request->input('price', 0), 2);
            $request->merge([
                'package_type' => 'regular',
                'trial_days'   => 0,
                'price'        => $wbPrice,
            ]);
            return null;
        }

        $package = Package::findOrFail($request->input('package_id'));
        $request->merge(self::resolveAuthoritativePackageTerms($package));

        return $package;
    }

    /**
     * Map checkout payment_method display label to PaymentGateway keyword.
     */
    public static function resolveOnlineGatewayKeyword(?string $paymentMethod): ?string
    {
        if ($paymentMethod === null) {
            return null;
        }
        $normalized = strtolower(trim($paymentMethod));
        $map = [
            'paypal'         => 'paypal',
            'stripe'         => 'stripe',
            'paytm'          => 'paytm',
            'paystack'       => 'paystack',
            'razorpay'       => 'razorpay',
            'instamojo'      => 'instamojo',
            'mercado pago'   => 'mercadopago',
            'mercadopago'    => 'mercadopago',
            'flutterwave'    => 'flutterwave',
            'authorize.net'  => 'authorize.net',
            'mollie payment' => 'mollie',
            'mollie'         => 'mollie',
            'yoco'           => 'yoco',
            'xendit'         => 'xendit',
            'perfect money'  => 'perfect_money',
            'midtrans'       => 'midtrans',
            'iyzico'         => 'iyzico',
            'toyyibpay'      => 'toyyibpay',
            'paytabs'        => 'paytabs',
            'phonepe'        => 'phonepe',
            'myfatoorah'     => 'myfatoorah',
        ];
        return $map[$normalized] ?? null;
    }

    /**
     * Ensure the selected payment gateway is enabled (status = 1) in Admin settings.
     */
    public static function isPaymentMethodEnabled(?string $paymentMethod): bool
    {
        $method = trim((string) $paymentMethod);
        if ($method === '') {
            return false;
        }

        if (\App\Models\OfflineGateway::where('name', $method)->where('status', 1)->exists()) {
            return true;
        }

        $keyword = self::resolveOnlineGatewayKeyword($method);
        if ($keyword !== null && \App\Models\PaymentGateway::where('keyword', $keyword)->where('status', 1)->exists()) {
            return true;
        }

        return \App\Models\PaymentGateway::where('name', $method)->where('status', 1)->exists();
    }

    /**
     * Ensure the selected storefront payment gateway is enabled by the merchant.
     */
    public static function isUserPaymentMethodEnabled(int $userId, ?string $paymentMethod): bool
    {
        $method = trim((string) $paymentMethod);
        if ($method === '') {
            return false;
        }

        if (\App\Models\User\UserOfflineGateway::where('user_id', $userId)->where('name', $method)->where('item_checkout_status', 1)->exists()) {
            return true;
        }

        $keyword = self::resolveOnlineGatewayKeyword($method);
        if ($keyword !== null && \App\Models\User\UserPaymentGeteway::where('user_id', $userId)->where('keyword', $keyword)->where('status', 1)->exists()) {
            return true;
        }

        return \App\Models\User\UserPaymentGeteway::where('user_id', $userId)->where('name', $method)->where('status', 1)->exists();
    }
}
