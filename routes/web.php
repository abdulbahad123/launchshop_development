<?php

use App\Models\User;

$requestHost = strtolower(str_replace('www.', '', request()->getHost() ?: ($_SERVER['HTTP_HOST'] ?? env('WEBSITE_HOST', 'localhost'))));
$requestHost = preg_replace('/:\d+$/', '', $requestHost);

// Permanently redirect launchshop subdomain to ecombuilder.* across whitelabels and SaaS admin (e.g. launchshop.saasreselling.in -> ecombuilder.saasreselling.in)
// Main domain launchshop.in remains completely untouched
if (str_starts_with($requestHost, 'launchshop.') && !in_array($requestHost, ['launchshop.in', 'launchshop.com', 'launchshop.top', 'launchshop.test', 'launchshop.local']) && !app()->runningInConsole()) {
    $targetHost = preg_replace('/^launchshop\./i', 'ecombuilder.', $requestHost);
    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
    $targetUrl = $scheme . '://' . $targetHost . ($_SERVER['REQUEST_URI'] ?? '/');
    header("Location: {$targetUrl}", true, 301);
    exit();
}

$cleanRequestHost = preg_replace('/^(launchshop|checkout|www|app|websitebuilder|website-builder|whatsappbulk|whatsapp-bulk|whatsapp|wa|ecombuilder|ecom-builder)\./i', '', $requestHost);
if ($cleanRequestHost === 'in' || $cleanRequestHost === 'com' || in_array($requestHost, ['launchshop.in', 'www.launchshop.in', 'launchshop.top', 'www.launchshop.top'])) {
    $cleanRequestHost = 'launchshop.in';
}

$envHost = strtolower((string) env('WEBSITE_HOST', ''));
$appHost = strtolower((string) parse_url(env('APP_URL', ''), PHP_URL_HOST));

$tenantBaseHosts = array_values(array_unique(array_filter([
    'localhost',
    '127.0.0.1',
    'launchshop.in',
    'launchshop.top',
    'saasreselling.com',
    'saasreselling.in',
    $envHost,
    $appHost,
    $cleanRequestHost,
])));

$isTenantSubdomain = false;
$reservedSubdomains = ['launchshop', 'checkout', 'www', 'app', 'admin', 'websitebuilder', 'website-builder', 'whatsappbulk', 'whatsapp', 'ecombuilder', 'ecom-builder'];

foreach ($tenantBaseHosts as $tenantBaseHost) {
    if (!empty($tenantBaseHost) && $cleanRequestHost !== $tenantBaseHost && str_ends_with($cleanRequestHost, '.' . $tenantBaseHost)) {
        $sub = explode('.', $cleanRequestHost)[0] ?? null;
        if (!in_array(strtolower($sub), $reservedSubdomains)) {
            $isTenantSubdomain = true;
            break;
        }
    }
}

$isLaunchShopCustomDomain = !empty(request()->attributes->get('is_launchshop_custom_domain')) || (function_exists('isLaunchShopCustomDomain') && isLaunchShopCustomDomain($cleanRequestHost));
$isWbAgencyDomain = (function_exists('isWbAgencyCustomDomain') && !empty(isWbAgencyCustomDomain($cleanRequestHost))) && !$isLaunchShopCustomDomain;
$isWbHost = (str_starts_with($requestHost, 'websitebuilder.') || str_starts_with($requestHost, 'website-builder.') || str_contains($requestHost, 'websitebuilder.') || str_contains($requestHost, 'website-builder.') || $isWbAgencyDomain);
$isWaHost = (str_starts_with($requestHost, 'whatsappbulk.') || str_starts_with($requestHost, 'whatsapp-bulk.') || str_starts_with($requestHost, 'whatsapp.'));
$isMainHost = str_starts_with($requestHost, 'launchshop.') || str_starts_with($requestHost, 'checkout.') || str_starts_with($requestHost, 'ecombuilder.') || str_starts_with($requestHost, 'ecom-builder.') || str_starts_with($requestHost, 'www.') || str_starts_with($requestHost, 'app.') || in_array($cleanRequestHost, $tenantBaseHosts);
$isCustomDomain = $isLaunchShopCustomDomain || (!$isWbHost && !$isWaHost && !$isMainHost && !isAgencyDomain($cleanRequestHost) && !$isTenantSubdomain);

Route::get('/midtrans/bank-notify', 'MidtransBankNotifyController@bank_notify')->name('midtrans.bank_notify');
Route::get('/check-payment', 'CronJobController@check_payment')->name('cron.check_payment');

Route::get('/myfatoorah/callback', 'MyFatoorahController@callback')->name('myfatoorah.success');
Route::get('myfatoorah/cancel', 'MyFatoorahController@cancel')->name('myfatoorah.cancel');

Route::get('/manifest.json', 'PwaController@manifest');
Route::get('/site.webmanifest', 'PwaController@manifest');
Route::get('/pwa-manifest', 'PwaController@manifest');
Route::get('/pwa-icon/{size}', 'PwaController@icon')->where('size', '[0-9]+');
Route::get('/sw.js', function () {
    $swPath = public_path('sw.js');
    if (!file_exists($swPath)) {
        return response("self.addEventListener('fetch', function(e){});", 200, ['Content-Type' => 'application/javascript']);
    }
    return response()->file($swPath, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
    ]);
});

Route::get('/invoice', 'Front\FrontendController@invoice')->name('front.invoice');

Route::get('/changelanguage/{lang}', 'Front\FrontendController@changeLanguage')->name('changeLanguage');

Route::get('/subcheck', 'CronJobController@expired')->name('cron.expired');
Route::post('/push', 'Front\PushController@store')->name('push-notification.store_endpoint');
Route::get('/checkout/whatsappbulk', [\App\Http\Controllers\Payment\RazorpayController::class, 'whatsappBulkCheckout'])->name('checkout.whatsappbulk');
Route::post('/checkout/whatsappbulk/success', [\App\Http\Controllers\Payment\RazorpayController::class, 'whatsappBulkSuccess'])->name('checkout.whatsappbulk.success');

/*=======================================================
******************** Admin Dashboard Routes **********************
=======================================================*/

Route::group(['prefix' => trim((string) config('app.admin_prefix', 'nrk-ctrl-94m2x'), '/'), 'middleware' => 'guest:admin'], function () {
    Route::get('/', 'Admin\LoginController@login')->name('admin.login');
    Route::get('/sso-login', 'Admin\LoginController@ssoLogin')->name('admin.sso_login');
    Route::post('/login', 'Admin\LoginController@authenticate')->name('admin.auth');

    Route::get('/mail-form', 'Admin\ForgetController@mailForm')->name('admin.forget.form');
    Route::post('/sendmail', 'Admin\ForgetController@sendmail')->name('admin.forget.mail')->middleware('Demo');
});

// Whitelabel Agency Portal Redirects
Route::get('/whitelabel/login', function () {
    $host = env('MAIN_ADMIN_HOST', 'saasreselling.com');
    return redirect()->away("https://{$host}/whitelabel-panel/login");
});
Route::get('/whitelabel-panel/login', function () {
    $host = env('MAIN_ADMIN_HOST', 'saasreselling.com');
    return redirect()->away("https://{$host}/whitelabel-panel/login");
});
Route::get('/whitelabel/dashboard', function () {
    $host = env('MAIN_ADMIN_HOST', 'saasreselling.com');
    return redirect()->away("https://{$host}/whitelabel/dashboard");
});
Route::get('/agency-portal/login', function () {
    $host = env('MAIN_ADMIN_HOST', 'saasreselling.com');
    return redirect()->away("https://{$host}/agency-portal/login");
});

// Always ensure front.index and user.login routes exist globally to prevent RouteNotFoundException in admin/subdomain views
if ($isWbHost || $isTenantSubdomain || $isCustomDomain) {
    Route::get('/platform-home', 'Front\FrontendController@index')->name('front.index');
    Route::get('/platform-login', 'User\Auth\LoginController@showLoginForm')->name('user.login');
}

// Only register main landing page routes if NOT on a tenant subdomain, custom domain or websitebuilder subdomain!
if (!$isWbHost && !$isWaHost && !$isTenantSubdomain && !$isCustomDomain) {
    Route::group(['middleware' => 'setlang'], function () {
        Route::get('/', 'Front\FrontendController@index')->name('front.index');
        Route::post('/subscribe', 'Front\FrontendController@subscribe')->name('front.subscribe');
        Route::get('/shops', 'Front\FrontendController@shops')->name('front.user.view');
        Route::get('/templates', 'Front\FrontendController@templates')->name('front.templates.view');
        Route::get('/templates/autologin/{username}', 'Front\FrontendController@autoLoginTemplate')->name('front.templates.autologin');
        Route::get('/contact', 'Front\FrontendController@contactView')->name('front.contact');
        Route::post('/admin/contact-msg', 'Front\FrontendController@adminContactMessage')->name('front.admin.contact.message')->middleware('Demo');
        Route::get('/faqs', 'Front\FrontendController@faqs')->name('front.faq.view');
        Route::get('/blog', 'Front\FrontendController@blogs')->name('front.blogs');
        Route::get('/blog/{slug}/{id}', 'Front\FrontendController@blogdetails')->name('front.blogdetails');
        Route::get('/pricing', 'Front\FrontendController@pricing')->name('front.pricing');
        Route::get('/registration/select-template/{status}/{id}', 'Front\FrontendController@selectTemplate')->name('front.select.template');
        Route::get('/registration/step-1/{status}/{id}', 'Front\FrontendController@step1')->name('front.register.view');
        Route::get('/check/{username}/username', 'Front\FrontendController@checkUsername')->name('front.username.check');
        Route::post('/otp/send', 'Front\FrontendController@sendOtp')->name('front.otp.send')->middleware('throttle:5,1');
        Route::post('/otp/verify', 'Front\FrontendController@verifyOtp')->name('front.otp.verify');
        Route::get('/p/{slug}', 'Front\FrontendController@dynamicPage')->name('front.dynamicPage');
        Route::get('/success', 'Front\CheckoutController@paymentSuccess')->name('success.page');
        Route::get('/about', 'Front\FrontendController@about')->name('front.about');
        Route::get('/privacy-policy', 'Front\FrontendController@privacyPolicy')->name('front.privacy-policy');
        Route::get('/terms-conditions', 'Front\FrontendController@termsConditions')->name('front.terms-conditions');
        Route::get('/cookie-policy', 'Front\FrontendController@cookiePolicy')->name('front.cookie-policy');
        Route::get('/refund-policy', 'Front\FrontendController@refundPolicy')->name('front.refund-policy');
        Route::get('/shipping-policy', 'Front\FrontendController@shippingPolicy')->name('front.shipping-policy');

        // Canonical SEO 301 redirects for vanity / legacy aliases
        Route::get('/pricing-plans', function () { return redirect('/pricing', 301); });
        Route::get('/select-theme', function () { return redirect('/templates', 301); });
        Route::get('/store-themes', function () { return redirect('/templates', 301); });
        Route::get('/stores-launched', function () { return redirect('/shops', 301); });
        Route::get('/about-us', function () { return redirect('/about', 301); });
        Route::get('/contact-us', function () { return redirect('/contact', 301); });
    });

    Route::group(['middleware' => ['web', 'guest', 'setlang']], function () {
        Route::get('/registration/final-step', 'Front\FrontendController@step2')->name('front.registration.step2');
        Route::get('/registration/final_step', 'Front\FrontendController@step2')->name('front.registration.final_step');
        Route::post('/checkout', 'Front\FrontendController@checkout')->name('front.checkout.view');

        Route::get('/login', 'User\Auth\LoginController@showLoginForm')->name('user.login');
        Route::post('/login', 'User\Auth\LoginController@login')->name('user.login.submit');
        Route::post('/login/otp', 'User\Auth\LoginController@loginWithOtp')->name('user.login.otp.submit');
        Route::post('/register/submit', 'User\Auth\RegisterController@register')->name('user-register-submit')->middleware('Demo');
        Route::get('/register/mode/{mode}/verify/{token}', 'User\Auth\RegisterController@token')->name('user-register-token');

        Route::post('/password/email', 'User\Auth\ForgotPasswordController@sendResetLinkEmail')->name('user.forgot.password.submit')->middleware('Demo');

        Route::get('/password/reset', 'User\Auth\ForgotPasswordController@showLinkRequestForm')->name('user.forgot.password.form');
        Route::post('/password/reset', 'User\Auth\ResetPasswordController@reset')->name('user.reset.password.submit')->middleware('Demo');
        Route::get('/password/reset/{token}/email/{email}', 'User\Auth\ResetPasswordController@showResetForm')->name('user.reset.password.form');

        Route::post('/forgot', 'User\Auth\ForgotPasswordController@forgetPasswordMail')->name('user-forgot-submit')->middleware('Demo');
    });

    Route::group(['middleware' => ['web', 'setlang']], function () {
        Route::post('/membership/checkout', 'Front\CheckoutController@checkout')->name('front.membership.checkout')->middleware('Demo');
        Route::get('/membership/checkout', function () {
            if (function_exists('isWebsiteBuilderCheckout') && isWebsiteBuilderCheckout()) {
                return redirect()->route('website-builder.checkout');
            }
            if (session()->has('data') || session()->has('errors')) {
                return redirect()->route('front.registration.step2');
            }
            return redirect()->route('front.index');
        })->name('front.membership.checkout.get');
        Route::post('/payment/instructions', 'Front\FrontendController@paymentInstruction')->name('front.payment.instructions');
        Route::prefix('membership')->group(function () {
            Route::get('paypal/success', "Payment\PaypalController@successPayment")->name('membership.paypal.success');
            Route::get('paypal/cancel', "Payment\PaypalController@cancelPayment")->name('membership.paypal.cancel');
            Route::get('stripe/cancel', "Payment\StripeController@cancelPayment")->name('membership.stripe.cancel');
            Route::post('paytm/payment-status', "Payment\PaytmController@paymentStatus")->name('membership.paytm.status');
            Route::get('paystack/success', 'Payment\PaystackController@successPayment')->name('membership.paystack.success');
            Route::post('mercadopago/cancel', 'Payment\MercadopagoController@cancelPayment')->name('membership.mercadopago.cancel');
            Route::get('mercadopago/success', 'Payment\MercadopagoController@successPayment')->name('membership.mercadopago.success');
            Route::post('razorpay/success', 'Payment\RazorpayController@successPayment')->name('membership.razorpay.success');
            Route::post('razorpay/cancel', 'Payment\RazorpayController@cancelPayment')->name('membership.razorpay.cancel');
            Route::get('instamojo/success', 'Payment\InstamojoController@successPayment')->name('membership.instamojo.success');
            Route::post('instamojo/cancel', 'Payment\InstamojoController@cancelPayment')->name('membership.instamojo.cancel');
            Route::post('flutterwave/success', 'Payment\FlutterWaveController@successPayment')->name('membership.flutterwave.success');

            Route::get('/mollie/success', 'Payment\MollieController@successPayment')->name('membership.mollie.success');
            Route::post('mollie/cancel', 'Payment\MollieController@cancelPayment')->name('membership.mollie.cancel');
            Route::get('anet/cancel', 'Payment\AuthorizenetController@cancelPayment')->name('membership.anet.cancel');

            Route::get('yoco/success', 'Payment\YocoController@successPayment')->name('membership.yoco.success');
            Route::get('xendit/success', 'Payment\XenditController@successPayment')->name('membership.xendit.success');
            Route::get('perfect_money/success', 'Payment\PerfectMoneyController@successPayment')->name('membership.perfect_money.success');
            Route::get('midtrans/success', 'Payment\MidtransController@successPayment')->name('membership.midtrans.success');
            Route::post('iyzico/success', 'Payment\IyzicoController@successPayment')->name('membership.iyzico.success');
            Route::get('toyyibpay/success', 'Payment\ToyyibpayController@successPayment')->name('membership.toyyibpay.success');
            Route::post('paytabs/success', 'Payment\PaytabsController@successPayment')->name('membership.paytabs.success');
            Route::post('phonepe/success', 'Payment\PhonePeController@successPayment')->name('membership.phonepe.success');

            Route::get('/offline/success', 'Front\CheckoutController@offlineSuccess')->name('membership.offline.success');
            Route::get('/trial/success', 'Front\CheckoutController@trialSuccess')->name('membership.trial.success');
        });

        Route::any('membership/cancel', 'Front\CheckoutController@cancelPayment')->name('membership.cancel');
    });
}

// Website Builder Product Suite (Isolated Module)
if (file_exists(base_path('routes/website-builder.php'))) {
    require base_path('routes/website-builder.php');
}
// WhatsApp Automation Product Suite (Isolated Module)
if (file_exists(base_path('routes/whatsapp-automation.php'))) {
    require base_path('routes/whatsapp-automation.php');
}


// Dynamic WhatsApp SaaS Landing Page (Pixel-by-pixel match of reference)
Route::get('/landing', 'Front\LandingPageController@index')->name('front.landing');
Route::get('/whatsapp-bulk', 'Front\LandingPageController@index')->name('front.landing.whatsapp_bulk');
Route::get('/whatsapp', 'Front\LandingPageController@index')->name('front.landing.whatsapp');
