<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Payment\AuthorizenetController;
use App\Http\Controllers\Payment\FlutterWaveController;
use App\Http\Controllers\Payment\InstamojoController;
use App\Http\Controllers\Payment\IyzicoController;
use App\Http\Controllers\Payment\MercadopagoController;
use App\Http\Controllers\Payment\MidtransController;
use App\Http\Controllers\Payment\MollieController;
use App\Http\Controllers\Payment\MyFatoorahController;
use App\Http\Controllers\Payment\PaypalController;
use App\Http\Controllers\Payment\PaystackController;
use App\Http\Controllers\Payment\PaytabsController;
use App\Http\Controllers\Payment\PaytmController;
use App\Http\Controllers\Payment\PerfectMoneyController;
use App\Http\Controllers\Payment\PhonePeController;
use App\Http\Controllers\Payment\RazorpayController;
use App\Http\Controllers\Payment\StripeController;
use App\Http\Controllers\Payment\ToyyibpayController;
use App\Http\Controllers\Payment\XenditController;
use App\Http\Controllers\Payment\YocoController;
use App\Http\Helpers\Common;
use App\Http\Helpers\MegaMailer;
use App\Http\Helpers\Uploader;
use App\Http\Helpers\UserPermissionHelper;
use App\Http\Requests\Checkout\CheckoutRequest;
use App\Models\Language;
use App\Models\Membership;
use App\Models\OfflineGateway;
use App\Models\Package;
use App\Models\User;
use App\Models\User\BasicSetting;
use App\Models\User\UserCurrency;
use App\Models\User\UserEmailTemplate;
use App\Models\User\UserFooter;
use App\Models\User\UserMenu;
use App\Models\User\UserPaymentGeteway;
use App\Models\User\UserPermission;
use App\Models\User\UserShopSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class CheckoutController extends Controller
{
    public function checkout(CheckoutRequest $request)
    {
        $targetPackage = Package::find($request['package_id']);
        if ($targetPackage && (stripos($targetPackage->title, 'basic') !== false || stripos($targetPackage->title, 'welcome') !== false)) {
            $userCheck = Auth::check() ? Auth::user() : User::where('email', $request->email)->first();
            if ($userCheck) {
                $hasUsedWelcome = Membership::where('user_id', $userCheck->id)
                    ->where(function($q) use ($targetPackage) {
                        $q->where('package_id', $targetPackage->id)
                          ->orWhereHas('package', function($pq) {
                              $pq->where('title', 'LIKE', '%basic%')->orWhere('title', 'LIKE', '%welcome%');
                          });
                    })->exists();
                if ($hasUsedWelcome) {
                    Session::flash('error', __('The Welcome Plan is for one-time evaluation only. This account has already used the Welcome Plan. Please select Standard or Premium to continue.'));
                    return back()->withInput();
                }
            }
        }

        $offline_payment_gateways = OfflineGateway::all()->pluck('name')->toArray();
        $currentLang = session()->has('lang') ?
            (Language::where('code', session()->get('lang'))->first())
            : (Language::where('is_default', 1)->first());
        $bs = $currentLang->basic_setting;
        $be = $currentLang->basic_extended;
        $request['status'] = 1;
        $request['mode'] = 'online';
        $request['receipt_name'] = null;
        Session::put('paymentFor', 'membership');
        $title = "You are purchasing a membership";
        $description = "Congratulation you are going to join our membership.Please make a payment for confirming your membership now!";
        if ($request->package_type == "trial") {
            $package = Package::select('ai_engine', 'ai_token_limit', 'ai_image_limit')
                ->findOrFail($request['package_id']);
            $request['price'] = 0.00;
            $request['payment_method'] = "-";
            $transaction_id = UserPermissionHelper::uniqidReal(8);
            $transaction_details = "Trial";
            $user = $this->store($request->all(), $transaction_id, $transaction_details, $request->price, $be, $request->password);

            $lastMemb = $user->memberships()->orderBy('id', 'DESC')->first();
            $activation = Carbon::parse($lastMemb->start_date);
            $expire = Carbon::parse($lastMemb->expire_date);
            $file_name = Common::makeInvoice($request->all(), "membership", $user, $request->password, $request['price'], "Trial", $request['phone'], $be->base_currency_symbol_position, $be->base_currency_symbol, $be->base_currency_text, $transaction_id, $package->title, 1);

            $mailer = new MegaMailer();
            $data = [
                'toMail' => $user->email,
                'toName' => $user->fname,
                'username' => $user->username,
                'package_title' => $package->title,
                'package_price' => ($be->base_currency_text_position == 'left' ? $be->base_currency_text . ' ' : '') . $package->price . ($be->base_currency_text_position == 'right' ? ' ' . $be->base_currency_text : ''),
                'activation_date' => $activation->toFormattedDateString(),
                'expire_date' => Carbon::parse($expire->toFormattedDateString())->format('Y') == '9999' ? 'Lifetime' : $expire->toFormattedDateString(),
                'membership_invoice' => $file_name,
                'website_title' => $bs->website_title,
                'templateType' => 'registration_with_trial_package',
                'type' => 'registrationWithTrialPackage'
            ];
            $mailer->mailFromAdmin($data);

            session()->flash('success', __('successful_payment'));
            session()->flash('new_user_username', $user->username);
            return redirect()->route('membership.trial.success');
        } elseif ($request->price == 0) {
            $package = Package::find($request['package_id']);
            $request['price'] = 0.00;
            $request['payment_method'] = "-";
            $transaction_id = UserPermissionHelper::uniqidReal(8);
            $transaction_details = "Free";
            $user = $this->store($request->all(), $transaction_id, $transaction_details, $request->price, $be, $request->password);


            $lastMemb = $user->memberships()->orderBy('id', 'DESC')->first();
            $activation = Carbon::parse($lastMemb->start_date);
            $expire = Carbon::parse($lastMemb->expire_date);
            $file_name = Common::makeInvoice($request->all(), "membership", $user, $request->password, $request['price'], "Free", $request['phone'], $be->base_currency_symbol_position, $be->base_currency_symbol, $be->base_currency_text, $transaction_id, $package->title, 1);

            $mailer = new MegaMailer();
            $data = [
                'toMail' => $user->email,
                'toName' => $user->fname,
                'username' => $user->username,
                'package_title' => $package->title,
                'package_price' => ($be->base_currency_text_position == 'left' ? $be->base_currency_text . ' ' : '') . $package->price . ($be->base_currency_text_position == 'right' ? ' ' . $be->base_currency_text : ''),
                'activation_date' => $activation->toFormattedDateString(),
                'expire_date' => Carbon::parse($expire->toFormattedDateString())->format('Y') == '9999' ? 'Lifetime' : $expire->toFormattedDateString(),
                'membership_invoice' => $file_name,
                'website_title' => $bs->website_title,
                'templateType' => 'registration_with_free_package',
                'type' => 'registrationWithFreePackage'
            ];
            $mailer->mailFromAdmin($data);


            session()->flash('success', __('successful_payment'));
            session()->flash('new_user_username', $user->username);
            return redirect()->route('success.page');
        } elseif ($request->payment_method == "Paypal") {
            $amount = round($request->price, 2);
            $paypal = new PaypalController();
            $cancel_url = route('membership.paypal.cancel');
            $success_url = route('membership.paypal.success');
            return $paypal->paymentProcess($request, $amount, $title, $success_url, $cancel_url);
        } elseif ($request->payment_method == "Stripe") {
            $amount = round($request->price, 2);
            $stripe = new StripeController();
            $cancel_url = route('membership.stripe.cancel');
            return $stripe->paymentProcess($request, $amount, $title, NULL, $cancel_url);
        } elseif ($request->payment_method == "Paytm") {
            if ($be->base_currency_text != "INR") {
                return redirect()->back()->with('error', __('only_paytm_INR'))->withInput($request->all());
            }
            $amount = $request->price;
            $item_number = uniqid('paytm-') . time();
            $callback_url = route('membership.paytm.status');
            $paytm = new PaytmController();
            return $paytm->paymentProcess($request, $amount, $item_number, $callback_url);
        } elseif ($request->payment_method == "Paystack") {
            if ($be->base_currency_text != "NGN") {
                return redirect()->back()->with('error', __('only_paystack_NGN'))->withInput($request->all());
            }
            $amount = $request->price * 100;
            $email = $request->email;
            $success_url = route('membership.paystack.success');
            $payStack = new PaystackController();
            return $payStack->paymentProcess($request, $amount, $email, $success_url, $be);
        } elseif ($request->payment_method == "Razorpay") {
            if ($be->base_currency_text != "INR") {
                return redirect()->back()->with('error', __('only_razorpay_INR'))->withInput($request->all());
            }
            $amount = $request->price;
            $item_number = uniqid('razorpay-') . time();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.razorpay.success');
            $razorpay = new RazorpayController();
            return $razorpay->paymentProcess($request, $amount, $item_number, $cancel_url, $success_url, $title, $description, $bs, $be);
        } elseif ($request->payment_method == "Instamojo") {
            if ($be->base_currency_text != "INR") {
                return redirect()->back()->with('error', __('only_instamojo_INR'))->withInput($request->all());
            }
            if ($request->price < 9) {
                session()->flash('warning', __('Minimum 10 INR required for this payment gateway'));
                return back()->withInput($request->all());
            }
            $amount = $request->price;
            $success_url = route('membership.instamojo.success');
            $cancel_url = route('membership.instamojo.cancel');
            $instaMojo = new InstamojoController();
            return $instaMojo->paymentProcess($request, $amount, $success_url, $cancel_url, $title, $be);
        } elseif ($request->payment_method == "Mercado Pago") {
            if ($be->base_currency_text != "BRL" && $be->base_currency_text != "ARS") {
                return redirect()->back()->with('error', __('only_mercadopago_BRL'))->withInput($request->all());
            }
            $amount = $request->price;
            $email = $request->email;
            $success_url = route('membership.mercadopago.success');
            $cancel_url = route('membership.mercadopago.cancel');
            $mercadopagoPayment = new MercadopagoController();
            return $mercadopagoPayment->paymentProcess($request, $amount, $success_url, $cancel_url, $email, $title, $description, $be);
        } elseif ($request->payment_method == "Flutterwave") {
            $available_currency = array(
                'BIF',
                'CAD',
                'CDF',
                'CVE',
                'EUR',
                'GBP',
                'GHS',
                'GMD',
                'GNF',
                'KES',
                'LRD',
                'MWK',
                'NGN',
                'RWF',
                'SLL',
                'STD',
                'TZS',
                'UGX',
                'USD',
                'XAF',
                'XOF',
                'ZMK',
                'ZMW',
                'ZWD'
            );
            if (!in_array($be->base_currency_text, $available_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }
            $amount = $request->price;
            $email = $request->email;
            $item_number = uniqid('flutterwave-') . time();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.flutterwave.success');
            $flutterWave = new FlutterWaveController();
            return $flutterWave->paymentProcess($request, $amount, $email, $item_number, $success_url, $cancel_url, $be);
        } elseif ($request->payment_method == "Authorize.net") {
            $available_currency = array('USD', 'CAD', 'CHF', 'DKK', 'EUR', 'GBP', 'NOK', 'PLN', 'SEK', 'AUD', 'NZD');
            if (!in_array($be->base_currency_text, $available_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }
            $amount = $request->price;
            $cancel_url = route('membership.anet.cancel');
            $anetPayment = new AuthorizenetController();
            return $anetPayment->paymentProcess($request, $amount, $cancel_url, $title, $be);
        } elseif ($request->payment_method == "Mollie Payment") {
            $available_currency = array('AED', 'AUD', 'BGN', 'BRL', 'CAD', 'CHF', 'CZK', 'DKK', 'EUR', 'GBP', 'HKD', 'HRK', 'HUF', 'ILS', 'ISK', 'JPY', 'MXN', 'MYR', 'NOK', 'NZD', 'PHP', 'PLN', 'RON', 'RUB', 'SEK', 'SGD', 'THB', 'TWD', 'USD', 'ZAR');
            if (!in_array($be->base_currency_text, $available_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }
            $amount = round(($request->price / $be->base_currency_rate), 2);
            $success_url = route('membership.mollie.success');
            $cancel_url = route('membership.mollie.cancel');
            $molliePayment = new MollieController();
            return $molliePayment->paymentProcess($request, $amount, $success_url, $cancel_url, $title, $be);
        } elseif ($request->payment_method == "Yoco") {
            if ($be->base_currency_text != "ZAR") {
                return redirect()->back()->with('error', __('Invalid Currency for Yoco Payment'))->withInput($request->all());
            }
            $amount = round($request->price, 2);
            $data = new YocoController();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.yoco.success');
            return $data->paymentProcess($request, $amount, $success_url, $cancel_url);
        } elseif ($request->payment_method == "Xendit") {
            $allowed_currency = array('IDR', 'PHP', 'USD', 'SGD', 'MYR');
            if (!in_array($be->base_currency_text, $allowed_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }

            $amount = round($request->price, 2);
            $data = new XenditController();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.xendit.success');
            return $data->paymentProcess($request, $amount, $success_url, $cancel_url, $be, $bs);
        } elseif ($request->payment_method == "Perfect money") {
            $allowed_currency = array('USD');
            if (!in_array($be->base_currency_text, $allowed_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }

            $amount = round($request->price, 2);
            $data = new PerfectMoneyController();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.perfect_money.success');
            $website_title =  $bs->website_title;
            return $data->paymentProcess($request, $amount, $success_url, $cancel_url, $be, $website_title);
        } elseif ($request->payment_method == "Midtrans") {
            $allowed_currency = array('IDR');
            if (!in_array($be->base_currency_text, $allowed_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }

            $amount = round($request->price, 2);
            $data = new MidtransController();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.midtrans.success');
            $website_title =  $bs->website_title;
            return $data->paymentProcess($request, $amount, $success_url, $cancel_url, $be, $website_title);
        } elseif ($request->payment_method == "Iyzico") {
            $allowed_currency = array('TRY');
            if (!in_array($be->base_currency_text, $allowed_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }

            $amount = round($request->price, 2);
            $data = new IyzicoController();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.iyzico.success');
            return $data->paymentProcess($request, $amount, $success_url, $cancel_url);
        } elseif ($request->payment_method == "Toyyibpay") {
            $allowed_currency = array('RM');
            if (!in_array($be->base_currency_text, $allowed_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }

            $amount = round($request->price, 2);
            $data = new ToyyibpayController();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.toyyibpay.success');
            return $data->paymentProcess($request, $amount, $success_url, $cancel_url);
        } elseif ($request->payment_method == "Paytabs") {
            $paytabInfo = paytabInfo('admin', null);
            if ($be->base_currency_text != $paytabInfo['currency']) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }

            $amount = round($request->price, 2);
            $data = new PaytabsController();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.paytabs.success');
            return $data->paymentProcess($request, $amount, $success_url, $cancel_url);
        } elseif ($request->payment_method == "Phonepe") {
            $allowed_currency = array('INR');
            if (!in_array($be->base_currency_text, $allowed_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }

            $amount = round($request->price, 2);
            $data = new PhonePeController();
            $cancel_url = route('membership.cancel');
            $success_url = route('membership.phonepe.success');
            return $data->paymentProcess($request, $amount, $success_url, $cancel_url);
        } elseif ($request->payment_method == "Myfatoorah") {
            $allowed_currency = array('KWD', 'SAR', 'BHD', 'AED', 'QAR', 'OMR', 'JOD');
            if (!in_array($be->base_currency_text, $allowed_currency)) {
                return redirect()->back()->with('error', __('invalid_currency'))->withInput($request->all());
            }

            $amount = round($request->price, 2);
            $data = new MyFatoorahController();
            $cancel_url = route('membership.cancel');
            return $data->paymentProcess($request, $amount, $cancel_url);
        } elseif (in_array($request->payment_method, $offline_payment_gateways)) {
            $request['mode'] = 'offline';
            $request['status'] = 0;
            $request['receipt_name'] = null;
            if (!$request->has('selected_template') || empty($request->selected_template)) {
                $request['selected_template'] = $request->template ?: session('selected_template', '');
            }
            if ($request->hasFile('receipt')) {
                $directory = public_path("assets/front/img/membership/receipt");
                $request['receipt_name'] = Uploader::upload_receipt($directory, $request->file('receipt'));
            }
            $amount = $request->price;
            $transaction_id = UserPermissionHelper::uniqidReal(8);
            $transaction_details = "offline";
            $password = $request->password;
            $user = $this->store($request, $transaction_id, json_encode($transaction_details), $amount, $be, $password);
            session()->flash('new_user_username', $user->username);
            return redirect()->route('membership.offline.success');
        }
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store($request, $transaction_id, $transaction_details, $amount, $be, $password)
    {
        $password = !empty($password) ? $password : ($request['password'] ?? (session('user_password') ?: 'Password@123'));

        if (session()->has('lang')) {
            $currentLang = Language::where('code', session()->get('lang'))->first();
        } else {
            $currentLang = Language::where('is_default', 1)->first();
        }
        $bs = $currentLang->basic_setting;
        $token = md5(time() . $request['username'] . $request['email']);
        $verification_link = "<a href='" . url('register/mode/' . $request['mode'] . '/verify/' . $token) . "' style=\"display: inline-block; padding: 10px 20px; font-family: sans-serif; font-size: 14px; font-weight: bold; color: #ffffff; background-color: #007bff; border-radius: 6px; text-decoration: none;\">Click Here</a>";

        $user = User::where('username', $request['username']);
        if ($user->count() == 0) {
            $user = User::create([
                'first_name' => $request['first_name'],
                'shop_name' => $request['shop_name'],
                'email' => $request['email'],
                'country_code' => $request['country_code'],
                'phone' => $request['phone'],
                'username' => $request['username'],
                'password' => bcrypt($password),
                'status' => 1,
                'online_status' => 1,
                'address' => $request["address"] ? $request["address"] : null,
                'city' => $request["city"] ? $request["city"] : null,
                'state' => $request["district"] ? $request["district"] : null,
                'country' => $request["country"] ? $request["country"] : null,
                'verification_link' => $token,
                'category_id' => $request['category'],
            ]);
            
            $user->email_verified = 1;
            $user->status = 1;
            $user->online_status = 1;
            $user->save();

            //customize
            $langCount = User\Language::where('user_id', $user->id)->count();
            $adminLangs = Language::get();
            if ($langCount == 0) {
                //create language for admin
                foreach ($adminLangs as $lang) {
                    $language = User\Language::create([
                        'name' => $lang->name,
                        'code' => $lang->code,
                        'is_default' => $lang->is_default,
                        'dashboard_default' => $lang->dashboard_default,
                        'rtl' => $lang->rtl,
                        'type' => 'admin',
                        'user_id' => $user->id,
                        'keywords' => $lang->customer_keywords
                    ]);

                    $menus = array(
                        array("text" => "Home", "href" => "", "icon" => "empty", "target" => "_self", "title" => "", "type" => "home"),
                        array("text" => "Shop", "href" => "", "icon" => "empty", "target" => "_self", "title" => "", "type" => "shop"),
                        array("text" => "Blog", "href" => "", "icon" => "empty", "target" => "_self", "title" => "", "type" => "blog"),
                        array("text" => "FAQ", "href" => "", "icon" => "empty", "target" => "_self", "title" => "", "type" => "faq"),
                        array("text" => "Contact", "href" => "", "icon" => "empty", "target" => "_self", "title" => "", "type" => "contact"),
                        array("text" => "About Us", "href" => "", "icon" => "empty", "target" => "_self", "title" => "", "type" => "about")
                    );

                    //create user default menus
                    UserMenu::create([
                        'user_id' => $user->id,
                        'language_id' => $language->id,
                        'menus' => json_encode($menus, true),
                    ]);
                }
            }

            //create user default currency usd
            $currCount = UserCurrency::where('user_id', $user->id)->where('is_default', 1)->count();
            if ($currCount == 0) {
                UserCurrency::create([
                    'text' => 'INR',
                    'symbol' => '₹',
                    'value' => '1',
                    'is_default' => 1,
                    'text_position' => 'left',
                    'symbol_position' => 'left',
                    'user_id' => $user->id,
                ]);
            }

            if (is_array($request)) {
                if (array_key_exists('conversation_id', $request)) {
                    $conversation_id = $request['conversation_id'];
                } else {
                    $conversation_id = null;
                }
            } else {
                $conversation_id = null;
            }

            if (!isset($request["status"])) {
                $status = 0;
            } else {
                $status = $request["status"];
            }

            $package = Package::find($request['package_id']);

            //create memership
            Membership::create([
                'price' => $amount,
                'currency' => $be->base_currency_text ? $be->base_currency_text : "USD",
                'currency_symbol' => $be->base_currency_symbol ? $be->base_currency_symbol : $be->base_currency_text,
                'payment_method' => $request["payment_method"],
                'transaction_id' => $transaction_id ? $transaction_id : 0,
                'status' => $status,
                'is_trial' => $request["package_type"] == "regular" ? 0 : 1,
                'trial_days' => $request["package_type"] == "regular" ? 0 : $request["trial_days"],
                'receipt' => $request["receipt_name"] ? $request["receipt_name"] : null,
                'transaction_details' => $transaction_details ? $transaction_details : null,
                'settings' => json_encode($be),
                'package_id' => $request['package_id'],
                'user_id' => $user->id,
                'start_date' => Carbon::parse($request['start_date']),
                'expire_date' => Carbon::parse($request['expire_date']),
                'ai_engine' => $package->ai_engine ?? null,
                'ai_token_limit' => $package->ai_token_limit ?? 0,
                'ai_image_limit' => $package->ai_image_limit ?? 0,
                'conversation_id' => $conversation_id
            ]);

            // create user permission form package
            $package = Package::findOrFail($request['package_id']);
            $features = json_decode($package->features, true);
            $features[] = "Contact";
            $features[] = "Footer Mail";
            $features[] = "Profile Listing";
            UserPermission::create([
                'package_id' => $request['package_id'],
                'user_id' => $user->id,
                'permissions' => json_encode($features)
            ]);

            //create user basic settings table
            // Resolve the actual theme from the selected template user's basic settings
            $selectedTheme = 'vegetables'; // default
            if (!empty($request['selected_template'])) {
                $templateUser = User::where('username', $request['selected_template'])->first();
                if ($templateUser) {
                    $templateTheme = BasicSetting::where('user_id', $templateUser->id)->value('theme');
                    if (!empty($templateTheme)) {
                        $selectedTheme = $templateTheme;
                    }
                }
            }
            BasicSetting::create([
                'user_id' => $user->id,
                'theme' => $selectedTheme,
                'email' => $request['email'],
                'from_name' => $request['shop_name']
            ]);

            // create payment gateways
            $payment_keywords = ['flutterwave', 'razorpay', 'paytm', 'paystack', 'instamojo', 'stripe', 'paypal', 'mollie', 'mercadopago', 'authorize.net', 'midtrans', 'iyzico', 'toyyibpay', 'phonepe', 'yoco', 'xendit', 'myfatoorah', 'paytabs', 'perfect_money'];
            foreach ($payment_keywords as $key => $value) {
                UserPaymentGeteway::create([
                    'title' => null,
                    'user_id' => $user->id,
                    'details' => null,
                    'keyword' => $value,
                    'subtitle' => null,
                    'name' => ucfirst($value),
                    'type' => 'automatic',
                    'information' => null,
                    'status' => 0
                ]);
            }

            // create email template
            $this->storeEmailTemplate($user->id);

            //create user shop settings
            $shop_settings = new UserShopSetting();
            $shop_settings->user_id = $user->id;
            $shop_settings->catalog_mode = 0;
            $shop_settings->item_rating_system = 1;
            $shop_settings->top_rated_count = 5;
            $shop_settings->top_selling_count = 5;
            $shop_settings->save();

            $footer = new UserFooter();
            $footer->footer_text = 'lorem ispum dummy text.';
            $footer->user_id = $user->id;
            $footer->language_id = $language->id;
            $footer->useful_links_title = 'Useful Links';
            $footer->copyright_text = null;
            $footer->footer_logo =  null;
            $footer->background_image =  null;
            $footer->save();

            // Get package details
            $packageObj  = Package::find($request['package_id']);
            $planName    = $packageObj ? $packageObj->title : 'Your Plan';
            $planPrice   = $packageObj ? ($be->base_currency_symbol . $packageObj->price) : '';

            //send verification email to user
            $mailer = new MegaMailer();
            $links = MegaMailer::getProductLinks($user->username);
            $data = [
                'toMail' => $user->email,
                'toName' => $user->first_name,
                'customer_name' => $user->first_name,
                'verification_link' => $verification_link,
                'website_title' => $bs->website_title,
                'templateType' => 'email_verification',
                'type' => 'emailVerification',
                'password' => $password,
                'package_title' => $planName,
                'login_link' => $links['login']
            ];
            $mailer->mailFromAdmin($data);

            // ── 1. WhatsApp welcome message with store credentials FIRST ──
            try {
                $phoneInput = $request['phone'] ?? ($request['phone_number'] ?? ($user->phone ?? ''));
                $countryCodeInput = $request['country_code'] ?? ($user->country_code ?? '91');
                $mobileNo = \App\Services\WhatsAppNotificationService::formatNumber($phoneInput, $countryCodeInput);
                $this->sendWelcomeWhatsApp($mobileNo, $request['username'] ?? $user->username, $password, $planName, $planPrice, $user->shop_name ?? $user->first_name, $user->email, $mobileNo, $user->first_name);
            } catch (\Exception $waEx) {
                Log::warning('Welcome WhatsApp send failed: ' . $waEx->getMessage());
            }

            // ── 2. Generate official membership invoice PDF & send WhatsApp invoice NEXT ──
            $invoiceFileName = null;
            try {
                $invoiceFileName = Common::makeInvoice(
                    $request,
                    "membership",
                    $user,
                    $password,
                    $amount,
                    $request["payment_method"] ?? 'Online',
                    $request['phone'] ?? $user->phone,
                    $be->base_currency_symbol_position ?? 'left',
                    $be->base_currency_symbol ?? '₹',
                    $be->base_currency_text ?? 'INR',
                    $transaction_id,
                    $planName,
                    $status
                );
            } catch (\Throwable $invEx) {
                Log::warning('Membership invoice generation failed: ' . $invEx->getMessage());
            }

            // ── 3. Send separate beautifully formatted credentials email with invoice attached ──
            try {
                $mailer->sendWelcomeCredentialsEmail($user, $password, $planName, $planPrice, $invoiceFileName);
            } catch (\Exception $emailEx) {
                Log::warning('Welcome credentials email send failed: ' . $emailEx->getMessage());
            }


            // Automatically seed template catalog for new user
            try {
                $seedArgs = [
                    'user'    => $user->id,
                    '--force' => true,
                ];
                if (!empty($request['selected_template'])) {
                    $seedArgs['--source'] = $request['selected_template'];
                }
                Artisan::call('template:seed-user', $seedArgs);
            } catch (\Exception $e) {
                \Log::warning('Template seeding failed for user ' . $user->id . ': ' . $e->getMessage());
            }
        } else {
            $user = $user->first();
            $effectivePassword = !empty($password) ? $password : ($request['password'] ?? '[Unchanged / Use your existing password]');
            // Send WhatsApp congratulations & store credentials + invoice for existing user launching/renewing theme
            try {
                $packageObj  = Package::find($request['package_id']);
                $planName    = $packageObj ? $packageObj->title : 'Your Plan';
                $planPrice   = $packageObj ? ($be->base_currency_symbol . $packageObj->price) : '';
                $phoneInput  = $user->phone ?: ($request['phone'] ?? ($request['phone_number'] ?? ''));
                $countryCode = $user->country_code ?: ($request['country_code'] ?? '91');
                $mobileNo    = \App\Services\WhatsAppNotificationService::formatNumber($phoneInput, $countryCode);

                // 1. WhatsApp credentials FIRST
                $this->sendWelcomeWhatsApp($mobileNo, $user->username, $effectivePassword, $planName, $planPrice, $user->shop_name ?? $user->first_name, $user->email, $mobileNo, $user->first_name);

                // 2. Generate invoice PDF & WhatsApp invoice NEXT
                $invoiceFileName = null;
                try {
                    $invoiceFileName = Common::makeInvoice(
                        $request,
                        "membership",
                        $user,
                        $effectivePassword,
                        $amount,
                        $request["payment_method"] ?? 'Online',
                        $phoneInput,
                        $be->base_currency_symbol_position ?? 'left',
                        $be->base_currency_symbol ?? '₹',
                        $be->base_currency_text ?? 'INR',
                        $transaction_id,
                        $planName,
                        $status
                    );
                } catch (\Throwable $invEx) {}

                // 3. Credentials email with invoice attached
                $mailer = new MegaMailer();
                $mailer->sendWelcomeCredentialsEmail($user, $effectivePassword, $planName, $planPrice, $invoiceFileName);
            } catch (\Throwable $waEx) {
                Log::warning('Welcome WhatsApp/Email for existing user failed: ' . $waEx->getMessage());
            }
        }

        // Mark the verified phone lead as purchased (if one exists for this number)
        try {
            $cleanPhone = preg_replace('/[^0-9]/', '', $request['phone'] ?? '');
            $cleanCode  = preg_replace('/[^0-9]/', '', $request['country_code'] ?? '');
            if ($cleanPhone) {
                $fullPhone = (strpos($cleanPhone, $cleanCode) === 0) ? $cleanPhone : $cleanCode . $cleanPhone;
                \App\Models\VerifiedPhoneLead::where('phone', $fullPhone)->update([
                    'purchased' => true,
                    'status' => 'Purchased',
                    'status_date' => now()
                ]);
            }
        } catch (\Exception $leadEx) {
            \Log::warning('VerifiedPhoneLead purchase mark failed: ' . $leadEx->getMessage());
        }

        session()->flash('new_user_username', $user->username);
        return $user;
    }

    private function storeEmailTemplate($user_id)
    {
        $templates = [
            'email_verification' => [
                'email_subject' => 'Please Verify Your Email Address',
                'email_body' => '<p>Dear {customer_name},</p>
                <p>Thank you for signing up with {website_title}! To complete your registration and activate your account, please verify your email address by clicking the link below:</p>
                <p>{verification_link}</p>
                <p>If you didn’t sign up for an account with {website_title}, please ignore this message.</p>
                <p>If you have any questions or need assistance, feel free to contact us.</p>
                <p>Best regards,</p>
                <p><strong>{website_title}</strong></p>'
            ],
            'product_order' => [
                'email_subject' => 'Product Order Confirmation',
                'email_body' => "<p>Dear {customer_name},</p>
                <p>Thank you for your order with {website_title}! We're excited to let you know that we’ve received your order. Below, you’ll find the details of your purchase.</p>
                <h3><strong>Order Summary</strong></h3>
                <ul>
                <li><strong>Order Number:</strong> {order_number}</li>
                <li><strong>Order Details:</strong> {order_link}</li>
                </ul>
                <h3><strong>Shipping Information</strong></h3>
                <ul>
                <li><strong>Name:</strong> {shipping_fname} {shipping_lname}</li>
                <li><strong>Address:</strong> {shipping_address}, {shipping_city}, {shipping_country}</li>
                <li><strong>Phone Number:</strong> {shipping_number}</li>
                </ul>
                <h3><strong>Billing Information</strong></h3>
                <ul>
                <li><strong>Name:</strong> {billing_fname} {billing_lname}</li>
                <li><strong>Address:</strong> {billing_address}, {billing_city}, {billing_country}</li>
                <li><strong>Phone Number:</strong> {billing_number}</li>
                </ul>
                <p>We will process and ship your order shortly, and you’ll receive an email notification once your items are on the way.</p>
                <p>If you have any questions or need assistance, please feel free to contact our customer support team.</p>
                <p>Thank you for choosing {website_title}!</p>
                <p>Best regards,<br><strong>{website_title}</strong></p>"
            ],
            'reset_password' => [
                'email_subject' => 'Reset Your Password',
                'email_body' => "<p>Dear {customer_name},</p>
                <p>We received a request to reset your password for your account on {website_title}. To proceed, please click the link below to reset your password:</p>
                <p>{password_reset_link}</p>
                <p>If you didn’t request a password reset, please ignore this email. Your account remains secure.</p>
                <p>If you need further assistance, feel free to reach out to our support team.</p>
                <p>Best regards,<br><strong>{website_title}</strong></p>"
            ],
            'product_order_status' => [
                'email_subject' => 'Product Order Status',
                'email_body' => "<p>Dear {customer_name},</p>
                <p>We wanted to provide you with an update on the status of your order with {website_title}.</p>
                <h3><strong>Order Status: {order_status}</strong></h3>
                <p>We are working hard to ensure your order is processed and shipped as quickly as possible. You can always log in to your account for the latest updates on your order.</p>
                <p>If you have any questions or need assistance, don’t hesitate to contact our customer support team. We’re here to help!</p>
                <p>Thank you for shopping with {website_title}.</p>
                <p>Best regards,<br><strong>{website_title}</strong></p>"
            ]
        ];

        foreach ($templates as $key => $val) {
            UserEmailTemplate::create([
                'user_id' => $user_id,
                'email_type' => $key,
                'email_subject' => $val['email_subject'],
                'email_body' => $val['email_body'],
            ]);
        }
    }

    public function offlineSuccess()
    {
        return view('front.offline-success', [
            'new_user_username' => session('new_user_username'),
        ]);
    }

    public function trialSuccess()
    {
        return view('front.trial-success', [
            'new_user_username' => session('new_user_username'),
        ]);
    }

    public function paymentSuccess()
    {
        return view('front.success', [
            'new_user_username' => session('new_user_username'),
        ]);
    }

    public function cancelPayment()
    {
        $requestData = Session::get('request');
        $paymentFor = Session::get('paymentFor');
        session()->flash('warning', __('cancel_payment'));
        if ($paymentFor == "membership") {
            return redirect()->route('front.register.view', ['status' => $requestData['package_type'], 'id' => $requestData['package_id']])->withInput($requestData);
        } else {
            return redirect()->route('user.plan.extend.checkout', ['package_id' => $requestData['package_id']])->withInput($requestData);
        }
    }

    /**
     * Send a welcome WhatsApp message with account credentials and store details after registration.
     */
    public function sendWelcomeWhatsApp(string $mobileNo, string $username, string $password, string $planName, string $planPrice, string $shopName, string $email, string $phone, ?string $firstName = null, ?string $invoiceFileName = null, ?string $otp = null): void
    {
        $links = MegaMailer::getProductLinks($username);
        $storeLiveLink = $links['store'];
        $loginLink = $links['login'];

        $storeDisplayName = !empty($shopName) ? $shopName : (!empty($firstName) ? $firstName : $username);
        $planDisplay = $planName . ($planPrice ? " ({$planPrice})" : "");
        $digitsOnly = \App\Services\WhatsAppNotificationService::formatNumber($mobileNo);

        if (empty($digitsOnly)) {
            Log::warning('sendWelcomeWhatsApp: Empty formatted number for input: ' . $mobileNo);
            return;
        }

        // 1. Dispatch primary Store Launch Credentials via WhatsAppNotificationService
        try {
            \App\Services\WhatsAppNotificationService::sendWebsiteLaunchCredentials(
                $digitsOnly,
                $storeDisplayName,
                $storeLiveLink,
                $loginLink,
                $email,
                $password,
                $planDisplay,
                'LaunchShop'
            );
        } catch (\Throwable $waCredEx) {
            Log::warning('WhatsApp credentials dispatch failed: ' . $waCredEx->getMessage());
        }

        // 2. Fallback / redundancy via MetaMerged cloud API
        $greetingName = !empty($firstName) ? $firstName : $storeDisplayName;
        $message = "🎉 *Congratulations! Your LaunchShop Store is Live!* 🚀\n\n"
            . "Hello *" . $greetingName . "*,\n"
            . "Congratulations on launching your store *" . $storeDisplayName . "*! Your online storefront and management dashboard are now fully ready.\n\n"
            . "👤 *Store Name:* " . $storeDisplayName . "\n"
            . "🌐 *Store Live Link:* " . $storeLiveLink . "\n"
            . "🔐 *Store Admin Login:*\n" . $loginLink . "\n\n"
            . "📋 *Your Login Credentials:*\n"
            . "📧 *Username / Email:* " . $username . " (" . $email . ")\n"
            . "🔑 *Password:* " . $password . "\n"
            . "📦 *Membership Plan:* " . $planDisplay . "\n\n"
            . "You can now add your products, customize your theme, and start accepting customer orders!\n\n"
            . "Need help? Reply to this message or chat with our support anytime.\n"
            . "– Team LaunchShop 🚀";

        try {
            $apiKey = 'a09a0ee3aae408f843020cbd6bccf590';
            Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json'
            ])->withoutVerifying()->post('https://app.metamerged.com/api/send', [
                'number'  => $digitsOnly,
                'type'    => 'text',
                'message' => $message,
            ]);
        } catch (\Throwable $e) {}
    }
}

