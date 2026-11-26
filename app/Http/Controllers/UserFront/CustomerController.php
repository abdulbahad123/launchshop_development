<?php

namespace App\Http\Controllers\UserFront;

use App\Http\Controllers\Controller;
use App\Http\Helpers\BasicMailer;
use App\Http\Helpers\Common;
use App\Http\Helpers\Uploader;
use App\Http\Helpers\UserPermissionHelper;
use App\Models\Customer;
use App\Models\CustomerWishList;
use App\Models\User\BasicSetting;
use App\Models\User\SEO;
use App\Models\User\UserEmailTemplate;
use App\Models\User\UserOrder;
use App\Models\User\UserShopSetting;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Config;
use Laravel\Socialite\Facades\Socialite;

class CustomerController extends Controller
{
    public function __construct()
    {
        $user = getUser();
        if (!$user) {
            return; // skip in CLI / non-HTTP context (e.g. artisan route:list)
        }
        $basic_settings = BasicSetting::where('user_id', $user->id)->first();
        if (!$basic_settings) {
            return;
        }
        Config::set('services.google.client_id', $basic_settings->google_client_id);
        Config::set('services.google.client_secret', $basic_settings->google_client_secret);
        Config::set('services.google.redirect', route('customer.google.callback', getParam()));
        if ($basic_settings->is_recaptcha == 1) {
            Config::set('captcha.sitekey', $basic_settings->google_recaptcha_site_key);
            Config::set('captcha.secret', $basic_settings->google_recaptcha_secret_key);
        }
    }
    public function login(Request $request, $domain = null)
    {
        $user = app()->bound('user') ? app('user') : getUser();
        $data['currentLanguage'] = app()->bound('userCurrentLang') ? app('userCurrentLang') : null;
        if ($request->filled('redirected') && $request->input('redirected') == 'checkout') {
            Session::put('redirectTo', route('front.user.checkout.final_step', getParam()));
        }

        $current_package = UserPermissionHelper::currentPackagePermission($user->id);
        if ($current_package) {
            $features = json_decode($current_package->features, true);
        } else {
            $features = [];
        }
        $data['features'] = $features;

        $data['pageHeading'] = $this->getUserPageHeading($data['currentLanguage']);
        // when user have to redirect to check out page after login.
        $data['seo'] = (!empty($data['currentLanguage']) && !empty($user)) ? SEO::where('language_id', $data['currentLanguage']->id)->where('user_id', $user->id)->first() : null;
        return view('user-front.customer.login', $data);
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        return $this->authUserViaProvider('google');
    }

    public function authUserViaProvider($provider)
    {
        $keywords = Common::get_keywords();
        $merchant = getUser();
        if (!$merchant) {
            return redirect()->route('front.index');
        }

        if (Session::has('redirectTo')) {
            $redirectUrl = Session::get('redirectTo');
            Session::forget('redirectTo');
        } else {
            $redirectUrl = route('customer.dashboard', getParam());
        }

        $user = Socialite::driver($provider)->stateless()->user();
        if ($provider == 'facebook') {
            $user = json_decode(json_encode($user), true);
        } elseif ($provider == 'google') {
            $user = json_decode(json_encode($user), true)['user'];
        }


        if ($provider == 'facebook') {
            $fname = $user['name'];
        } elseif ($provider == 'google') {
            $fname = $user['given_name'];
            $lname = $user['family_name'];
        }
        $email = $user['email'];
        $provider_id = $user['id'];


        // retrieve user via the email and merchant user_id
        $customer = Customer::where([['email', $email], ['provider_id', $provider_id], ['user_id', $merchant->id]])->first();

        // If not found by provider_id, check if they already signed up with the same email
        if (empty($customer)) {
            $customer = Customer::where([['email', $email], ['user_id', $merchant->id]])->first();
            if ($customer) {
                $customer->provider_id = $provider_id;
                $customer->save();
            }
        }

        // if doesn't exist, store the new user's info (email, name, avatar, provider_name, provider_id)
        if (empty($customer)) {
            $customer = new Customer();
            $customer->email = $email;
            $customer->first_name = $fname;
            if ($provider == 'google') {
                $customer->last_name = @$lname;
            }
            $customer->username = $provider_id;
            $customer->provider_id = $provider_id;
            $customer->user_id = $merchant->id;
            $customer->status = 1;
            $customer->email_verified =  1;
            $customer->email_verified_at =  Carbon::now();
            $customer->save();
        }

        // authenticate the user
        Auth::guard('customer')->login($customer);

        // if user is banned
        if ($customer->status == 0) {
            Auth::guard('customer')->logout();
            Session::flash('error', $keywords['Your account has been banned'] ?? __('Your account has been banned'));
            return redirect()->route('customer.login', getParam());
        }

        // if logged in successfully
        return redirect($redirectUrl);
    }

    public function loginSubmit(Request $request, $domain = null)
    {
        $user = getUser();
        $keywords = Common::get_keywords();
        $basic_settings = BasicSetting::where('user_id', $user->id)->select('is_recaptcha')->first();

        // at first, get the url from session which will be redirected after login
        if (Session::has('redirectTo')) {
            $redirectURL = Session::get('redirectTo');
        } else {
            $redirectURL = null;
        }
        $current_package = UserPermissionHelper::currentPackagePermission($user->id);
        if ($current_package) {
            $features = json_decode($current_package->features, true);
        } else {
            $features = [];
        }

        $rules = [
            'email' => 'required|email',
            'password' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }
        // get the email and password which has provided by the user
        $credentials = $request->only('email', 'password', 'user_id');
        // login attempt

        if (Auth::guard('customer')->attempt($credentials)) {
            $authUser = Auth::guard('customer')->user();

            $isCheckoutFlow = Session::has('redirectTo')
                || $request->input('redirected') == 'checkout'
                || (Session::has('cart_' . $user->username) && !empty(Session::get('cart_' . $user->username)));

            // first, check whether the user's email address verified or not
            if ($authUser->email_verified_at == null) {
                if ($isCheckoutFlow) {
                    // Auto-verify directly during checkout so customer can place their order immediately
                    $authUser->email_verified = 1;
                    $authUser->email_verified_at = Carbon::now();
                    $authUser->status = 1;
                    $authUser->save();
                } else {
                    Session::flash('error', $keywords['Please, verify your email address'] ?? __('Please, verify your email address'));
                    // logout auth user as condition not satisfied
                    Auth::guard('customer')->logout();
                    return redirect()->back();
                }
            }

            // second, check whether the user's account is active or not
            if ($authUser->status == 0) {
                Session::flash('error', $keywords['Sorry, your account has been deactivated'] ?? __('Sorry, your account has been deactivated'));
                // logout auth user as condition not satisfied
                Auth::guard('customer')->logout();
                return redirect()->back();
            }

            // otherwise, redirect auth user to next url
            if ($isCheckoutFlow && empty($redirectURL)) {
                $redirectURL = route('front.user.checkout.final_step', getParam());
            }

            if ($redirectURL == null) {
                return redirect()->route('customer.dashboard', getParam());
            } else {
                // before, redirect to next url forget the session value
                Session::forget('redirectTo');
                return redirect($redirectURL);
            }
        } else {
            Session::flash('error', $keywords['The provided credentials do not match our records'] ?? __('The provided credentials do not match our records'));
            return redirect()->back();
        }
    }
    public function forgetPassword($domain = null)
    {
        $user = app('user');
        $userCurrentLang = app('userCurrentLang');

        $data['pageHeading'] = $this->getUserPageHeading($userCurrentLang);
        $data['seo'] = SEO::where('language_id', $userCurrentLang->id)->where('user_id', $user->id)
            ->select('forget_password_meta_keywords', 'forget_password_meta_description')
            ->first();
        return view('user-front.customer.forget-password', $data);
    }
    public function sendMail(Request $request)
    {
        $rootUser = getUser();
        $keywords = Common::get_keywords();
        $basic_settings = BasicSetting::where('user_id', $rootUser->id)->select('is_recaptcha')->first();
        if (is_null($rootUser->first_name && $rootUser->last_name)) {
            $website_title = $rootUser->username;
        } else {
            $website_title =  $rootUser->first_name . ' ' . $rootUser->last_name;
        }
        $current_package = UserPermissionHelper::currentPackagePermission($rootUser->id);
        if ($current_package) {
            $features = json_decode($current_package->features, true);
        } else {
            $features = [];
        }

        $rules = [
            'email' => 'required|string',
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $input = trim($request->email);
        $digits = preg_replace('/[^0-9]/', '', $input);

        $user = Customer::where('user_id', $rootUser->id)
            ->where(function ($query) use ($input, $digits) {
                $query->where('email', $input);
                if (!empty($digits)) {
                    $query->orWhere('contact_number', $digits)
                        ->orWhere('contact_number', 'LIKE', '%' . substr($digits, -10));
                }
            })->first();

        if (empty($user)) {
            Session::flash("error", $keywords['Sorry, no account found with this email address or phone number'] ?? __('Sorry, no account found with this email address or phone number'));
            return back()->withInput();
        }

        $name = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        if (empty($name)) {
            $name = $user->username ?? 'Customer';
        }
        $token = uniqid();
        $user->verification_token = $token;
        $user->save();

        $resetUrl = route('customer.reset_password', ['token' => $token, getParam()]);

        // 1. WhatsApp notification dispatch
        $waSent = false;
        $customerPhone = preg_replace('/[^0-9]/', '', $user->contact_number ?? '');
        if (!empty($customerPhone)) {
            try {
                $res = \App\Services\WhatsAppNotificationService::sendMessage($customerPhone, $waMessage);
                if (!empty($res['success'])) {
                    $waSent = true;
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("CustomerController WhatsApp reset error: " . $e->getMessage());
            }
        }

        // 2. Email dispatch with template and failover
        $mailSent = false;
        if (!empty($user->email)) {
            try {
                $mailTemplate = UserEmailTemplate::where([['email_type', 'reset_password'], ['user_id', $rootUser->id]])->first();
                $mailSubject = $mailTemplate->email_subject ?? "Reset Password - {$website_title}";
                $mailBody = $mailTemplate->email_body ?? "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 24px;'>
                        <h2>{$website_title}</h2>
                        <h3>Hello {customer_name},</h3>
                        <p>We received a request to reset your password. Click below to reset:</p>
                        <p>{password_reset_link}</p>
                    </div>
                ";

                $linkHtml = '<a href="' . $resetUrl . '" style="background:#ff5a2c;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;display:inline-block;font-weight:bold;">' . ($keywords['Click Here'] ?? __('Click Here')) . '</a>';
                $mailBody = str_replace('{customer_name}', $name, $mailBody);
                $mailBody = str_replace('{password_reset_link}', $linkHtml, $mailBody);
                $mailBody = str_replace('{website_title}', $website_title, $mailBody);

                $info = DB::table('basic_extendeds')
                    ->select('is_smtp', 'smtp_host', 'smtp_port', 'encryption', 'smtp_username', 'smtp_password', 'from_mail', 'from_name')
                    ->first();

                $data = [
                    'smtp_status'   => $info->is_smtp ?? 1,
                    'smtp_host'     => (!empty($info->smtp_host) && !str_contains($info->smtp_host, 'metroshop.in')) ? $info->smtp_host : env('MAIL_HOST', 'mail.nooryak.in'),
                    'smtp_port'     => $info->smtp_port ?? env('MAIL_PORT', 465),
                    'encryption'    => $info->encryption ?? env('MAIL_ENCRYPTION', 'ssl'),
                    'smtp_username' => (!empty($info->smtp_username) && !str_contains($info->smtp_username, 'metroshop.in')) ? $info->smtp_username : env('MAIL_USERNAME', 'infosaasreselling@nooryak.in'),
                    'smtp_password' => $info->smtp_password ?? env('MAIL_PASSWORD', 'Admin@nooryak'),
                    'from_mail'     => ($info && !empty($info->from_mail) && !str_contains($info->from_mail, 'metroshop.in')) ? $info->from_mail : (config('mail.from.address') ?: 'infosaasreselling@nooryak.in'),
                    'from_name'     => !empty($website_title) ? $website_title : (($info && !empty($info->from_name)) ? $info->from_name : 'Store'),
                    'reply_to'      => !empty($rootUser->email) ? $rootUser->email : null,
                    'reply_to_name' => $website_title,
                    'recipient'     => $user->email,
                    'subject'       => $mailSubject,
                    'body'          => $mailBody,
                ];

                $mailSent = BasicMailer::sendMail($data);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("CustomerController BasicMailer reset error: " . $e->getMessage());
            }

            // Native PHP mail() fail-safe fallback
            if (!$mailSent) {
                try {
                    $headers  = "MIME-Version: 1.0\r\n";
                    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                    $fromMail = ($info && !empty($info->from_mail) && !str_contains($info->from_mail, 'metroshop.in')) ? $info->from_mail : (config('mail.from.address') ?: 'infosaasreselling@nooryak.in');
                    $fromName = !empty($website_title) ? $website_title : (($info && !empty($info->from_name)) ? $info->from_name : 'Store');
                    $replyToMail = !empty($rootUser->email) ? $rootUser->email : $fromMail;
                    $headers .= "From: {$fromName} <{$fromMail}>\r\n";
                    $headers .= "Reply-To: {$fromName} <{$replyToMail}>\r\n";
                    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
                    if (@mail($user->email, $mailSubject, $mailBody, $headers)) {
                        $mailSent = true;
                    }
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("CustomerController native mail() fallback error: " . $e->getMessage());
                }
            }
        }

        // Status response adhering to requirements
        if ($waSent && $mailSent) {
            $statusMsg = $keywords['Password reset link has been sent to your registered mobile and email.'] ?? __('Password reset link has been sent to your registered mobile and email.');
        } elseif ($waSent) {
            $statusMsg = $keywords['Password reset link has been sent to your registered mobile number.'] ?? __('Password reset link has been sent to your registered mobile number.');
        } else {
            $statusMsg = $keywords['Password reset link has been sent to your registered email address.'] ?? __('Password reset link has been sent to your registered email address.');
        }

        Session::flash('success', $statusMsg);
        return redirect()->back();
    }


    public function resetPassword(Request $request, $domain = null)
    {
        $token = $request->query('token') ?: $request->input('token');
        if (empty($token)) {
            Session::flash('error', __('Invalid or expired reset link.'));
            return redirect()->route('front.index');
        }
        $user = getUser() ?: getRootUser();
        return view('user-front.customer.reset-password', compact('token', 'user'));
    }

    public function resetPasswordSubmit(Request $request, $domain = null)
    {
        $keywords = Common::get_keywords();
        $token = $request->input('token') ?: $request->query('token');

        $rules = [
            'new_password' => 'required|confirmed|min:6',
            'new_password_confirmation' => 'required'
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()->back()->withInput()->withErrors($validator);
        }

        if (empty($token)) {
            Session::flash('error', $keywords['Invalid or expired reset link. Please request a new one.'] ?? __('Invalid or expired reset link. Please request a new one.'));
            return back()->withInput();
        }

        $rootUser = getRootUser() ?: getUser();
        $customer = null;

        if ($rootUser && isset($rootUser->id)) {
            $customer = Customer::where('verification_token', $token)->where('user_id', $rootUser->id)->first();
        }

        if (empty($customer)) {
            // Failsafe: verification_token is globally unique (uniqid)
            $customer = Customer::where('verification_token', $token)->first();
        }

        if (empty($customer)) {
            Session::flash('error', $keywords['This password reset link is invalid or has already been used. Please request a new one.'] ?? __('This password reset link is invalid or has already been used. Please request a new one.'));
            return back()->withInput();
        }

        $customer->password = Hash::make($request->new_password);
        $customer->verification_token = null;
        $customer->save();

        Session::flash('success', $keywords['Password reset successfully! You can now log in with your new password.'] ?? __('Password reset successfully! You can now log in with your new password.'));
        return redirect()->route('customer.login', getParam());
    }

    public function signup(Request $request, $domain = null)
    {
        $user = app()->bound('user') ? app('user') : getUser();
        $data['currentLanguage'] = app()->bound('userCurrentLang') ? app('userCurrentLang') : null;

        if ($request->filled('redirected') && $request->input('redirected') == 'checkout') {
            Session::put('redirectTo', route('front.user.checkout.final_step', getParam()));
        }

        $data['pageHeading'] = $this->getUserPageHeading($data['currentLanguage']);
        // when user have to redirect to check out page after login.
        $data['seo'] = (!empty($data['currentLanguage']) && !empty($user)) ? SEO::where('language_id', $data['currentLanguage']->id)->where('user_id', $user->id)->first() : null;
        $basic_settings = !empty($user) ? BasicSetting::where('user_id', $user->id)->select('is_recaptcha', 'google_recaptcha_site_key', 'google_recaptcha_secret_key')->first() : null;
        if ($basic_settings && $basic_settings->is_recaptcha == 1) {
            Config::set('captcha.sitekey', $basic_settings->google_recaptcha_site_key);
            Config::set('captcha.secret', $basic_settings->google_recaptcha_secret_key);
        }

        return view('user-front.customer.signup', $data);
    }

    public function signupSubmit(Request $request, $domain = null)
    {
        $user = getUser();
        $keywords = Common::get_keywords();
        $basic_settings = BasicSetting::where('user_id', $user->id)->select('is_recaptcha')->first();
        $current_package = UserPermissionHelper::currentPackagePermission($user->id);
        if ($current_package) {
            $features = json_decode($current_package->features, true);
        } else {
            $features = [];
        }
        $rules = [
            'username' => [
                'required',
                'max:255',
                function ($attribute, $value, $fail) use ($user) {
                    if (Customer::where('username', $value)->where('user_id', $user->id)->count() > 0) {
                        $fail($keywords['Username has already been taken'] ?? __('Username has already been taken'));
                    }
                }
            ],
            'email' => ['required', 'email', 'max:255', function ($attribute, $value, $fail) use ($user) {
                if (Customer::where('email', $value)->where('user_id', $user->id)->count() > 0) {
                    $fail($keywords['Email has already been taken'] ?? __('Email has already been taken'));
                }
            }],
            'password' => 'required|confirmed',
            'password_confirmation' => 'required',
            'g-recaptcha-response' => in_array('Google Recaptcha', $features) && $basic_settings->is_recaptcha == 1 ? 'required|captcha' : '',
        ];
        $messages = [
            'g-recaptcha-response.required' => $keywords['Please verify that you are not a robot'] ?? __('Please verify that you are not a robot'),
            'g-recaptcha-response.captcha' => $keywords['Captcha error! try again later or contact site admin'] ?? __('Captcha error! try again later or contact site admin'),
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }
        $customer = new Customer;
        $customer->username = $request->username;
        $customer->first_name = $request->first_name ?? $request->username;
        $customer->email = $request->email;
        $customer->user_id = $user->id;
        $customer->password = Hash::make($request->password);
        // first, generate a random string
        $randStr = Str::random(20);
        // second, generate a token
        $token = md5($randStr . $request->username . $request->email);

        $customer->verification_token = $token;

        $isCheckoutFlow = Session::has('redirectTo')
            || $request->input('redirected') == 'checkout'
            || (Session::has('cart_' . $user->username) && !empty(Session::get('cart_' . $user->username)));

        // Auto-verify on local environment or when user is checking out
        if ($isCheckoutFlow || config('app.env') === 'local') {
            $customer->email_verified = 1;
            $customer->email_verified_at = Carbon::now();
            $customer->status = 1;
            $customer->verification_token = null;
        }

        $customer->save();

        if ($isCheckoutFlow || config('app.env') === 'local') {
            // Auto login directly and proceed to checkout
            Auth::guard('customer')->login($customer);
            Session::flash('success', $keywords['Registration successful'] ?? __('Registration successful'));

            $targetCheckout = Session::get('redirectTo', route('front.user.checkout.final_step', getParam()));
            Session::forget('redirectTo');
            return redirect($targetCheckout);
        }

        // send a mail to user for verify his/her email address
        if (is_null($user->first_name && $user->last_name)) {
            $website_title = $user->username;
        } else {
            $website_title =  $user->first_name . ' ' . $user->last_name;
        }

        $this->sendVerificationMail($request, $token, $user->id, $website_title);

        return redirect()
            ->back()
            ->with('sendmail', $keywords['We need to verify your email address. We have sent an email to'] ?? __('We need to verify your email address. We have sent an email to') . ' ' . $request->email . ' ' . $keywords['to verify your email address. Please click link in that email to continue'] ?? __('to verify your email address. Please click link in that email to continue'));
    }

    public function sendVerificationMail(Request $request, $token, $user_id, $website_title)
    {
        // first get the mail template information from db
        $mailTemplate = UserEmailTemplate::where([['email_type', 'email_verification'], ['user_id', $user_id]])->first();

        $mailSubject = !is_null($mailTemplate->email_subject) ? $mailTemplate->email_subject : "Verify your email address.";
        $mailBody = $mailTemplate->email_body;
        // second get the website title & mail's smtp information from db
        $info = DB::table('basic_extendeds')
            ->select('is_smtp', 'smtp_host', 'smtp_port', 'encryption', 'smtp_username', 'smtp_password', 'from_mail', 'from_name')
            ->first();

        $link = '<a href=' . route('customer.signup.verify', ['token' => $token, getParam()]) . '>Click Here</a>';
        if (!is_null($mailBody)) {
            // replace template's curly-brace string with actual data
            $mailBody = str_replace('{customer_name}', $request->username, $mailBody);
            $mailBody = str_replace('{verification_link}', $link, $mailBody);
            $mailBody = str_replace('{website_title}', $website_title, $mailBody);
        } else {
            $mailBody = "<p>Dear $request->username ,</p>
            <p>Please verify your email address before access your dashboard</p>
            $link
            <p>Thanks, $website_title</p>
            ";
        }

        /******** Send mail  ********/
        $data = [];
        $data['smtp_status'] = $info->is_smtp;
        $data['smtp_host'] = $info->smtp_host;
        $data['smtp_port'] = $info->smtp_port;
        $data['encryption'] = $info->encryption;
        $data['smtp_username'] = $info->smtp_username;
        $data['smtp_password'] = $info->smtp_password;

        //mail info in array
        $data['from_mail'] = $info->from_mail ?? env('MAIL_FROM_ADDRESS');
        $data['from_name'] = !empty($website_title) ? $website_title : 'Store';
        $data['reply_to'] = !empty($user->email) ? $user->email : null;
        $data['reply_to_name'] = !empty($website_title) ? $website_title : 'Store';
        $data['recipient'] = $request->email;
        $data['subject'] = $mailSubject;
        $data['body'] = $mailBody;
        BasicMailer::sendMail($data);
        return;
    }
    public function signupVerify(Request $request, $domain = null, $token = null)
    {
        if (is_null($token) && !is_null($domain)) {
            $token = $domain;
        }
        $keywords = Common::get_keywords();
        try {
            $user = Customer::where('verification_token', $token)->firstOrFail();
            // after verify user email, put "null" in the "verification token"
            $user->update([
                'email_verified_at' => date('Y-m-d H:i:s'),
                'status' => 1,
                'email_verified' => 1,
                'verification_token' => null
            ]);
            Session::flash('success', $keywords['Your email has verified'] ?? __('Your email has verified'));
            // after email verification, authenticate this user
            Auth::guard('customer')->login($user);
            return redirect()->route('customer.dashboard', getParam());
        } catch (ModelNotFoundException $e) {
            Session::flash('error', $keywords['Could not verify your email'] ?? __('Could not verify your email'));
            return redirect()->route('customer.signup', getParam());
        }
    }

    public function redirectToDashboard($domain = null)
    {
        $data['author'] = app('user');
        $data['language'] = app('userCurrentLang');
        $data['pageHeading'] = $this->getUserPageHeading($data['language']);
        $customer = Auth::guard('customer')->user();
        $data['authUser'] = $customer;
        $customer_id = $customer->id;
        $data['orders'] = UserOrder::where('customer_id', $customer_id)->orderBy('created_at', 'desc')->limit(5)->get();
        $data['pending_orders'] = UserOrder::where([['customer_id', $customer_id], ['order_status', 'pending']])->count();
        $data['processing_orders'] = UserOrder::where([['customer_id', $customer_id], ['order_status', 'processing']])->count();
        $data['completed_orders'] = UserOrder::where([['customer_id', $customer_id], ['order_status', 'completed']])->count();

        return view('user-front.customer.dashboard', $data);
    }

    public function editProfile()
    {
        $currentLanguage = app('userCurrentLang');
        $queryResult['pageHeading'] = $this->getUserPageHeading($currentLanguage);
        $queryResult['authUser'] = Auth::guard('customer')->user();
        return view('user-front.customer.edit-profile', $queryResult);
    }

    public function updateProfile(Request $request)
    {
        $keywords = Common::get_keywords();
        $img = $request->file('image');
        $allowedExts = array('jpg', 'png', 'jpeg');
        $rules = [
            'image' => [
                function ($attribute, $value, $fail) use ($img, $allowedExts) {
                    if (!empty($img)) {
                        $ext = $img->getClientOriginalExtension();
                        if (!in_array($ext, $allowedExts)) {
                            return $fail($keywords['Only png, jpg, jpeg image is allowed'] ?? __("Only png, jpg, jpeg image is allowed"));
                        }
                    }
                },
            ],
        ];

        $request->validate($rules);
        $authUser = Auth::guard('customer')->user();
        $directory = public_path('assets/user-front/images/users/');
        if ($request->hasFile('image')) {
            @unlink($directory . $authUser->image);
            $proPic = $request->file('image');
            $picName = Uploader::upload_picture($directory, $proPic);
        }
        $allowedProfileFields = $request->only([
            'first_name', 'last_name', 'contact_number', 'address', 'city', 'state', 'country',
            'shipping_fname', 'shipping_lname', 'shipping_email', 'shipping_number',
            'shipping_city', 'shipping_state', 'shipping_address', 'shipping_country',
            'billing_fname', 'billing_lname', 'billing_email', 'billing_number',
            'billing_city', 'billing_state', 'billing_address', 'billing_country'
        ]);
        if ($request->exists('image')) {
            $allowedProfileFields['image'] = $picName;
        }
        $authUser->update($allowedProfileFields);
        Session::flash('success', $keywords['Updated successfully'] ?? __('Updated successfully'));
        return redirect()->back();
    }

    public function slider($domain = null, ?Request $request = null)
    {
        $filename = null;
        $request->validate([
            'file' => 'mimes:jpg,jpeg,png|required',
        ]);
        if ($request->hasFile('file')) {
            $filename = Uploader::upload_picture('assets/user/img/ads/slider-images', $request->file('file'));
        }
        return response()->json(['status' => 'success', 'file_id' => $filename]);
    }

    public function changePassword()
    {
        $data['authUser'] = Auth::guard('customer')->user();
        $currentLanguage = app('userCurrentLang');
        $data['pageHeading'] = $this->getUserPageHeading($currentLanguage);
        return view('user-front.customer.change-password', $data);
    }

    public function updatePassword(Request $request)
    {
        $keywords = Common::get_keywords();
        $rules = [
            'current_password' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (!Hash::check($value, Auth::guard('customer')->user()->password)) {
                        $fail($keywords['Your password was not updated, since the provided current password does not match'] ?? __('Your password was not updated, since the provided current password does not match'));
                    }
                }
            ],
            'new_password' => 'required|confirmed',
            'new_password_confirmation' => 'required'
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }
        $user = Auth::guard('customer')->user();
        $user->update([
            'password' => Hash::make($request->new_password)
        ]);
        Session::flash('success', $keywords['Updated successfully'] ?? __('Updated successfully'));
        return redirect()->back();
    }
    public function logoutSubmit(Request $request, $domain = null)
    {
        Auth::guard('customer')->logout();
        return redirect()->route('customer.login', getParam());
    }

    public function shippingdetails($domain = null)
    {
        $user = getUser();
        $currentLanguage = app('userCurrentLang');
        $pageHeading = $this->getUserPageHeading($currentLanguage);
        $bex = UserShopSetting::where('user_id', $user->id)->first();
        $user = Auth::guard('customer')->user();
        return view('user-front.customer.shipping_details', compact('user', 'pageHeading'));
    }
    public function shippingupdate(Request $request)
    {
        $keywords = Common::get_keywords();
        $request->validate([
            "shipping_fname" => 'required',
            "shipping_lname" => 'required',
            "shipping_email" => 'required',
            "shipping_number" => 'required',
            "shipping_city" => 'required',
            "shipping_address" => 'required',
            "shipping_country" => 'required',
        ]);
        Auth::guard('customer')->user()->update($request->all());
        Session::flash('success', $keywords['Updated successfully'] ?? __('Updated successfully'));
        return back();
    }
    public function billingdetails()
    {
        $queryResult['user'] = getUser();
        $currentLanguage = app('userCurrentLang');
        $queryResult['pageHeading'] = $this->getUserPageHeading($currentLanguage);
        Auth::guard('customer')->user();
        return view('user-front.customer.billing_details', $queryResult);
    }
    public function billingupdate(Request $request)
    {
        $keywords = Common::get_keywords();
        $request->validate([
            "billing_fname" => 'required',
            "billing_lname" => 'required',
            "billing_email" => 'required',
            "billing_number" => 'required',
            "billing_city" => 'required',
            "billing_address" => 'required',
            "billing_country" => 'required',
        ]);
        Auth::guard('customer')->user()->update($request->all());
        Session::flash('success', $keywords['Updated successfully'] ?? __('Updated successfully'));
        return back();
    }

    public function customerOrders($domain = null)
    {
        $data['author'] = getUser();
        $userCurrentLang = app('userCurrentLang');
        $data['pageHeading'] = $this->getUserPageHeading($userCurrentLang);

        $data['orders'] = UserOrder::where('customer_id', Auth::guard('customer')->user()->id)->orderBy('id', 'DESC')->paginate(10);
        return view('user-front.customer.order', $data);
    }

    public function customerWishlist($domain = null)
    {
        $user = app('user');
        $data['language'] = app('userCurrentLang');

        $data['pageHeading'] = $this->getUserPageHeading($data['language']);

        $data['wishlist'] = CustomerWishList::where([['customer_id', Auth::guard('customer')->user()->id], ['user_id', $user->id]])
            ->with('item.itemContents')
            ->orderBy('id', 'DESC')->get();
        $data['user_id'] = $user->id;
        return view('user-front.customer.wishlist', $data);
    }

    public function removefromWish($domain = null, $id = null)
    {
        if (is_null($id)) {
            $id = $domain;
        }
        $keywords = Common::get_keywords();
        if (env('DEMO_MODE') == 'active') {
            return response()->json(['message' => 'This is Demo version. You can not change anything.']);
        }
        $customerId = Auth::guard('customer')->id();
        $data['wishlist'] = CustomerWishList::where('id', $id)->where('customer_id', $customerId)->firstOrFail()->delete();
        Session::flash('error', $keywords['Item removed successfully'] ?? __('Item removed successfully'));
        return response()->json(['message' => 'remove_from_wishlist']);
    }

    public function orderdetails($domain = null, $id = null)
    {
        if (is_null($id)) {
            $id = $domain;
        }
        $user = getUser();
        $customerId = Auth::guard('customer')->id();
        $data['currentLanguage'] = app('userCurrentLang');
        $data['currentCurrency'] = Common::getUserCurrentCurrency($user->id);

        $data['data'] = UserOrder::where('id', $id)
            ->where('user_id', $user->id)
            ->where('customer_id', $customerId)
            ->firstOrFail();
        return view('user-front.customer.order_details', $data);
    }

    public function orderTracking(Request $request, $domain = null)
    {
        $data['currentLanguage'] = app('userCurrentLang');
        $userCurrentLang = app('userCurrentLang');
        $data['pageHeading'] = $this->getUserPageHeading($userCurrentLang);

        $customerId = Auth::guard('customer')->user()->id;

        if ($request->filled('order_id')) {
            $order = UserOrder::where('customer_id', $customerId)
                ->with('orderitems.item')
                ->findOrFail($request->order_id);
            $data['trackOrder'] = $order;
        }

        $data['orders'] = UserOrder::where('customer_id', $customerId)
            ->with('orderitems')
            ->orderBy('id', 'DESC')
            ->paginate(10);

        return view('user-front.customer.order-tracking', $data);
    }

    public function onlineSuccess()
    {;
        Session::forget('user_coupon_' . app('user')->username);
        Session::forget('coupon_amount');
        return view('user-front.success');
    }
}
