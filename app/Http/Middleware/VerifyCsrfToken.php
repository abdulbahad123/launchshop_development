<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * Indicates whether the XSRF-TOKEN cookie should be set on the response.
     *
     * @var bool
     */
    protected $addHttpCookie = true;

    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        '*/order/paytm/payment-status',
        '*/order/flutterwave/success',
        '/product/flutterwave/notify',
        '/product/razorpay/notify',
        '/product/payumoney/notify',
        '/product/mercadopago/notify',
        'membership/paytm/payment-status',
        'membership/mercadopago/cancel',
        'membership/razorpay/success',
        'membership/razorpay/cancel',
        'membership/instamojo/cancel',
        'membership/flutterwave/success',
        'membership/mollie/cancel',
        'membership/iyzico/success',
        'membership/paytabs/success',
        'membership/phonepe/success',
        'checkout/whatsappbulk/success',
        '*/coupon',
        '*/paytabs/success',
        '*/iyzico/success',
    ];
}
