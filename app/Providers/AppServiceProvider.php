<?php

namespace App\Providers;

use App\Http\Helpers\UserPermissionHelper;
use App\Models\BasicExtended;
use App\Models\CustomerWishList;
use App\Models\User\UserContact;
use App\Models\User\UserCurrency;
use App\Models\User\UserFooter;
use App\Models\User\UserHeader;
use App\Models\User\UserItemCategory;
use App\Models\User\UserMenu;
use App\Models\User\UserUlink;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Pagination\Paginator;
use Symfony\Component\Mime\MimeTypes;
use App\Http\Helpers\ExtensionMimeTypeGuesser;
use App\Models\Social;
use App\Models\Language;
use App\Models\User\Language as UserLanguage;
use App\Models\Menu;
use App\Models\User\BasicSetting;
use App\Models\User\BasicExtende;
use App\Models\User\SEO;
use App\Models\User\UserPermission;
use App\Models\User\UserShopSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Session;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // On tenant subdomains (e.g. store.domain.top), serve static assets from the main domain
        // so assets load with valid SSL even if the subdomain lacks a wildcard certificate.
        if (!app()->runningInConsole() && empty(config('app.asset_url'))) {
            $reqHost = strtolower(preg_replace('/:\d+$/', '', preg_replace('/^www\./i', '', $_SERVER['HTTP_HOST'] ?? '')));
            $appUrl = (string) config('app.url', '');
            $appHost = strtolower(preg_replace('/^www\./i', '', (string) parse_url($appUrl, PHP_URL_HOST)));
            $envHost = strtolower(preg_replace('/:\d+$/', '', preg_replace('/^www\./i', '', (string) env('WEBSITE_HOST', ''))));

            $candidateBaseHosts = array_values(array_unique(array_filter([
                (!empty($envHost) && !in_array($envHost, ['localhost', '127.0.0.1'], true)) ? $envHost : null,
                (!empty($appHost) && !in_array($appHost, ['localhost', '127.0.0.1'], true)) ? $appHost : null,
            ])));

            foreach ($candidateBaseHosts as $baseHost) {
                if (!empty($reqHost) && $reqHost !== $baseHost && str_ends_with($reqHost, '.' . $baseHost)) {
                    $scheme = ($baseHost === $appHost) ? parse_url($appUrl, PHP_URL_SCHEME) : null;
                    if (empty($scheme)) {
                        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
                        $scheme = $isHttps ? 'https' : 'http';
                    }
                    config(['app.asset_url' => $scheme . '://' . $baseHost]);
                    break;
                }
            }
        }

        // Register fallback MIME guesser as early as possible so that any
        // request handling / error reporting / validation has guesser support.
        try {
            MimeTypes::getDefault()->registerGuesser(new ExtensionMimeTypeGuesser());
        } catch (\Throwable $e) {
        }

        $this->app->bind(\SimpleSoftwareIO\QrCode\Generator::class, function () {
            return new \App\Libraries\QrCodeGenerator();
        });

        $this->app->bind('qrcode', function () {
            return new \App\Libraries\QrCodeGenerator();
        });

        $this->app->bind('user', function () {
            return getUser();
        });

        //user front current langauge
        $this->app->singleton('userCurrentLang', function () {
            $user = app('user');
            if (empty($user) || !is_object($user) || !isset($user->id)) {
                return null;
            }
            if (session()->has('user_lang_' . $user->username) && session()->get('user_lang_' . $user->username) !== 'ar') {
                $userCurrentLang = UserLanguage::where('code', session()->get('user_lang_' . $user->username))
                    ->where('user_id', $user->id)
                    ->where('code', '!=', 'ar')
                    ->where('rtl', '!=', 1)
                    ->first();
                if (empty($userCurrentLang)) {
                    $userCurrentLang = UserLanguage::where('is_default', 1)->where('user_id', $user->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
                    if (empty($userCurrentLang)) {
                        $userCurrentLang = UserLanguage::where('user_id', $user->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->orderBy('id', 'asc')->first();
                    }

                    if (!empty($userCurrentLang)) {
                        session()->put('user_lang_' . $user->username, $userCurrentLang->code);
                    }
                }
            } else {
                $userCurrentLang = UserLanguage::where('is_default', 1)->where('user_id', $user->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
                if (empty($userCurrentLang)) {
                    $userCurrentLang = UserLanguage::where('user_id', $user->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->orderBy('id', 'asc')->first();
                }

                if (!empty($userCurrentLang)) {
                    session()->put('user_lang_' . $user->username, $userCurrentLang->code);
                }
            }
            return $userCurrentLang;
        });

        //user basic-settings
        $this->app->singleton('userBs', function () {
            $user = app('user');
            if (empty($user) || !is_object($user) || !isset($user->id)) {
                return null;
            }
            $userBs = BasicSetting::where('user_id', $user->id)->first();
            if (empty($userBs)) {
                $userBs = new BasicSetting();
                $userBs->user_id = $user->id;
                $userBs->theme = 'grocery';
            } elseif (app()->bound('theme.service')) {
                $userBs->theme = app('theme.service')->getActiveTheme();
            }
            return $userBs;
        });

        //user theme-service
        $this->app->singleton('theme.service', function () {
            return new \App\Services\ThemeService();
        });

        //user basic-extend
        $this->app->singleton('userBe', function () {
            $user = app('user');
            $userCurrentLang = app('userCurrentLang');
            if (empty($user) || !is_object($user) || empty($userCurrentLang)) {
                return null;
            }
            $userBe = BasicExtende::where([
                ['user_id', $user->id],
                ['language_id', $userCurrentLang->id]
            ])->first();

            return $userBe;
        });

        //user item-categories
        $this->app->singleton('categories', function () {
            $user = app('user');
            $userCurrentLang = app('userCurrentLang');
            if (empty($user) || !is_object($user) || empty($userCurrentLang)) {
                return collect([]);
            }
            $categories = UserItemCategory::with([
                'subcategories' => function ($query) {
                    return $query->where('status', 1);
                }
            ])->where('language_id', $userCurrentLang->id)
                ->where([['user_id', $user->id], ['status', 1]])
                ->orderBy('serial_number', 'ASC')
                ->get();

            return $categories;
        });
        //user header-content
        $this->app->singleton('header', function () {
            $user = app('user');
            $userCurrentLang = app('userCurrentLang');
            if (empty($user) || !is_object($user) || empty($userCurrentLang)) {
                return null;
            }
            $header = UserHeader::where('language_id', $userCurrentLang->id)
                ->where('user_id', $user->id)
                ->first();
            return $header;
        });
        //user usefull links
        $this->app->singleton('ulinks', function () {
            $user = app('user');
            $userCurrentLang = app('userCurrentLang');
            if (empty($user) || !is_object($user) || empty($userCurrentLang)) {
                return collect([]);
            }
            $ulinks = UserUlink::where('language_id', $userCurrentLang->id)
                ->where('user_id', $user->id)
                ->get();

            if ($ulinks->isEmpty()) {
                // Dynamically fallback to merchant's active policy / custom pages
                $pages = \App\Models\User\UserPage::join('user_page_contents', 'user_page_contents.page_id', 'user_pages.id')
                    ->where('user_pages.user_id', $user->id)
                    ->where('user_pages.status', 1)
                    ->where('user_page_contents.language_id', $userCurrentLang->id)
                    ->select('user_page_contents.title', 'user_page_contents.slug')
                    ->orderBy('user_pages.serial_number', 'asc')
                    ->get();

                $dynamicLinks = collect([]);
                foreach ($pages as $p) {
                    $linkObj = new \stdClass();
                    $linkObj->name = $p->title;
                    if (empty($user->custom_domain) || $user->custom_domain_status != 1) {
                        $linkObj->url = url('/' . $user->username . '/page/' . $p->slug);
                    } else {
                        $linkObj->url = url('/page/' . $p->slug);
                    }
                    $dynamicLinks->push($linkObj);
                }
                return $dynamicLinks;
            }

            return $ulinks;
        });
        //user footer content
        $this->app->singleton('footer', function () {
            $user = app('user');
            $userCurrentLang = app('userCurrentLang');
            if (empty($user) || !is_object($user) || empty($userCurrentLang)) {
                return null;
            }
            $footer = UserFooter::where('language_id', $userCurrentLang->id)
                ->where('user_id', $user->id)
                ->first();
            return $footer;
        });
        //user currency
        $this->app->singleton('userCurrency', function () {
            $user = app('user');
            if (empty($user) || !is_object($user) || !isset($user->id)) {
                return collect([]);
            }
            $userCurrency = UserCurrency::where('user_id', $user->id)
                ->get();
            if ($userCurrency->isEmpty()) {
                $fallback = new UserCurrency();
                $fallback->id = 999999;
                $fallback->user_id = $user->id;
                $fallback->is_default = 1;
                $fallback->symbol = '₹';
                $fallback->text = 'INR';
                $fallback->value = 1;
                $fallback->symbol_position = 'left';
                $userCurrency = collect([$fallback]);
            }
            return $userCurrency;
        });
        //user languages
        $this->app->singleton('userLangs', function () {
            $user = app('user');
            if (empty($user) || !is_object($user) || !isset($user->id)) {
                return collect([]);
            }
            $userLangs = UserLanguage::where('user_id', $user->id)
                ->where('code', '!=', 'ar')
                ->where('rtl', '!=', 1)
                ->get();
            return $userLangs;
        });
        //user Contact info
        $this->app->singleton('userContact', function () {
            $user = app('user');
            $userCurrentLang = app('userCurrentLang');
            if (empty($user) || !is_object($user) || empty($userCurrentLang)) {
                return null;
            }
            $userContact = UserContact::where([
                ['user_id', $user->id],
                ['language_id', $userCurrentLang->id]
            ])->first();

            // Check for dummy template values that may have been seeded by old demo migrations
            $dummyPhones = ['72007 70351', '7200770351', '6374913298', '1234567890'];
            $dummyEmails = ['nooryaktechnologies@gmail.com', 'admin@launchshop.in'];
            $dummyAddresses = ['Triplicane, Chennai, IND', 'Triplicane, Chennai'];

            if (!$userContact) {
                // First-time store launch: dynamically initialize contact from user profile
                $userContact = new UserContact();
                $userContact->user_id = $user->id;
                $userContact->language_id = $userCurrentLang->id;
                $userContact->contact_numbers = $user->phone;
                $userContact->contact_mails = $user->email;
                $userContact->contact_addresses = $user->address;
            } else {
                // If contact numbers/mails/addresses are blank or holding old demo template data, fallback to real merchant profile
                if (empty(trim((string)$userContact->contact_numbers)) || in_array(trim((string)$userContact->contact_numbers), $dummyPhones)) {
                    if (!empty($user->phone)) {
                        $userContact->contact_numbers = $user->phone;
                    }
                }
                if (empty(trim((string)$userContact->contact_mails)) || in_array(trim((string)$userContact->contact_mails), $dummyEmails)) {
                    if (!empty($user->email)) {
                        $userContact->contact_mails = $user->email;
                    }
                }
                if (empty(trim((string)$userContact->contact_addresses)) || in_array(trim((string)$userContact->contact_addresses), $dummyAddresses)) {
                    if (!empty($user->address)) {
                        $userContact->contact_addresses = $user->address;
                    }
                }
            }

            return $userContact;
        });
        //user shoping settings
        $this->app->singleton('shop_settings', function () {
            $user = app('user');
            if (empty($user) || !is_object($user) || !isset($user->id)) {
                return null;
            }
            $shop_settings = UserShopSetting::where('user_id', $user->id)->first();
            return $shop_settings;
        });
        //user social_medias
        $this->app->singleton('social_medias', function () {
            $user = app('user');
            if (empty($user) || !is_object($user) || !isset($user->id)) {
                return collect([]);
            }
            $social_medias = $user->social_media()->get() ?? collect([]);
            return $social_medias;
        });

        //admin all languages
        $this->app->singleton('langs', function () {
            return Language::all();
        });
        //admin front current language
        $this->app->singleton('currentLang', function () {
            if (session()->has('lang')) {
                $currentLang = Language::where('code', session()->get('lang'))->first();
            } else {
                $currentLang = Language::where('is_default', 1)->first();
            }
            return $currentLang;
        });
        //selected currency for currency converter helper
        $this->app->singleton('userCurrentCurr', function () {
            if (Session::has('myfatoorah_user')) {
                $user = Session::get('myfatoorah_user');
            } else {
                $user = app('user');
            }

            if (empty($user) || !is_object($user) || !isset($user->id)) {
                return null;
            }


            if (session()->has('user_curr_' . $user->username)) {
                $userCurrentCurr = UserCurrency::where('id', session()->get('user_curr_' . $user->username))->first();

                if (empty($userCurrentCurr)) {
                    $userCurrentCurr = UserCurrency::where('is_default', 1)->where('user_id', $user->id)->first();
                    if (empty($userCurrentCurr)) {
                        $userCurrentCurr = UserCurrency::where('user_id', $user->id)->orderBy('id', 'asc')->first();
                    }

                    if (!empty($userCurrentCurr)) {
                        session()->put('user_curr_' . $user->username, $userCurrentCurr->id);
                    }
                }
            } else {
                $userCurrentCurr = UserCurrency::where('is_default', 1)->where('user_id', $user->id)->first();
                if (empty($userCurrentCurr)) {
                    $userCurrentCurr = UserCurrency::where('user_id', $user->id)->orderBy('id', 'asc')->first();
                }

                if (!empty($userCurrentCurr)) {
                    session()->put('user_curr_' . $user->username, $userCurrentCurr->id);
                }
            }

            if (empty($userCurrentCurr)) {
                $fallback = new UserCurrency();
                $fallback->id = 999999;
                $fallback->user_id = $user->id;
                $fallback->is_default = 1;
                $fallback->symbol = '₹';
                $fallback->text = 'INR';
                $fallback->value = 1;
                $fallback->symbol_position = 'left';
                $userCurrentCurr = $fallback;
            }

            session()->put('user_curr_' . $user->username, $userCurrentCurr->id);
            session()->put('user_curr_sign_' . $user->username, $userCurrentCurr->symbol);

            return $userCurrentCurr;
        });
        //selected currency for currency converter helper
        $this->app->singleton('userDefaultCurrency', function () {
            if (Session::has('myfatoorah_user')) {
                $user = Session::get('myfatoorah_user');
            } else {
                $user = app('user');
            }

            $userDefaultCurrency = UserCurrency::where('is_default', 1)
                ->where('user_id', $user->id)
                ->first();

            //if currency is not set as default then set the first currency as default
            if (is_null($userDefaultCurrency)) {
                $userDefaultCurrency = UserCurrency::where('user_id', $user->id)->first();

                if ($userDefaultCurrency) {
                    $userDefaultCurrency->update(['is_default' => 1]);
                }
            }

            if (empty($userDefaultCurrency)) {
                $fallback = new UserCurrency();
                $fallback->id = 999999;
                $fallback->user_id = $user->id;
                $fallback->is_default = 1;
                $fallback->symbol = '₹';
                $fallback->text = 'INR';
                $fallback->value = 1;
                $fallback->symbol_position = 'left';
                $userDefaultCurrency = $fallback;
            }

            return $userDefaultCurrency;
        });
    }

    public function changePreferences($userId)
    {
        $currentPackage = UserPermissionHelper::currentPackagePermission($userId);

        $preference = UserPermission::where([
            ['user_id', $userId]
        ])->first();

        if (empty($preference)) {
            return;
        }

        // if current package does not match with 'package_id' of 'user_permissions' table, then change 'package_id' in 'user_permissions'
        if (!empty($currentPackage) && ($currentPackage->id != $preference->package_id)) {
            $preference->package_id = $currentPackage->id;

            $features = !empty($currentPackage->features) ? json_decode($currentPackage->features, true) : [];
            $features[] = "Contact";
            $features[] = "Footer Mail";
            $features[] = "Profile Listing";
            $preference->permissions = json_encode($features);
            $preference->package_id = $currentPackage->id;
            $preference->save();
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Register extension-based MIME guesser as fallback
        // when php_fileinfo extension is not enabled on the server.
        try {
            MimeTypes::getDefault()->registerGuesser(new ExtensionMimeTypeGuesser());
        } catch (\Throwable $e) {
            // Silently ignore — worst case upload still works via client extension
        }

        try {
            $be = BasicExtended::first();
            $tz = (!empty($be) && !empty($be->timezone)) ? $be->timezone : 'Asia/Kolkata';
            date_default_timezone_set($tz);
            config(['app.timezone' => $tz]);
        } catch (\Exception $e) {
            date_default_timezone_set('Asia/Kolkata');
            config(['app.timezone' => 'Asia/Kolkata']);
        }

        User::created(function ($user) {
            if (app()->runningInConsole()) {
                return;
            }

            // skip if this is a template user
            if (!empty($user->template_serial_number) && (int) $user->template_serial_number === 2) {
                return;
            }

                // Seeding happens later when the tenant theme/template is known.
        });

        Paginator::useBootstrap();

        if (!app()->runningInConsole()) {
            $socials = Social::orderBy('serial_number', 'ASC')->get();
            $langs = app('langs');

            View::composer('*', function ($view) {
                $currentLang = app('currentLang');
                $bs = $currentLang->basic_setting;
                $be = $currentLang->basic_extended;

                $view->with('bs', $bs);
                $view->with('be', $be);
                $view->with('currentLang', $currentLang);
            });

            View::composer(['front.*'], function ($view) {
                $currentLang = app('currentLang');
                if (Menu::where('language_id', $currentLang->id)->count() > 0) {
                    $menus = Menu::where('language_id', $currentLang->id)->first()->menus;
                } else {
                    $menus = json_encode([]);
                }

                if ($currentLang->rtl == 1) {
                    $rtl = 1;
                } else {
                    $rtl = 0;
                }

                $view->with('menus', $menus);
                $view->with('rtl', $rtl);
            });

            View::composer(['user.*'], function ($view) {
                if (Auth::check()) {
                    $userId = Auth::user()->id;
                    // change package_id in 'user_permissions'
                    $this->changePreferences($userId);
                    $userBs = DB::table('user_basic_settings')->where('user_id', $userId)->first();
                  
                    $package = \App\Http\Helpers\UserPermissionHelper::currentPackagePermission($userId);
                    if (!empty($package)) {
                        $permissions = \App\Http\Helpers\UserPermissionHelper::packagePermission($userId);
                        $permissions = json_decode($permissions, true);
                        $view->with(['permissions' => $permissions]);
                    }

                    //for translate tenant dashboard start
                    $userDashboardLang = null;

                    if (session()->has('userDashboardLang') && session()->get('userDashboardLang') !== 'ar') {
                        $userDashboardLang = UserLanguage::where('code', session()->get('userDashboardLang'))->where('user_id', $userId)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
                    }
                    if (empty($userDashboardLang) && Cookie::has('userDashboardLang') && Cookie::get('userDashboardLang') !== 'ar') {
                        $userDashboardLang = UserLanguage::where('code', Cookie::get('userDashboardLang'))->where('user_id', $userId)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
                    }
                    if (empty($userDashboardLang)) {
                        $hasDashColUser = \Illuminate\Support\Facades\Schema::hasColumn('user_languages', 'dashboard_default');
                        $userDashboardLang = $hasDashColUser ? UserLanguage::where('dashboard_default', 1)->where('user_id', $userId)->first() : null;
                    }
                    if (empty($userDashboardLang)) {
                        $userDashboardLang = UserLanguage::where('is_default', 1)->where('user_id', $userId)->first();
                    }
                    if (empty($userDashboardLang)) {
                        $userDashboardLang = UserLanguage::where('code', 'en')->where('user_id', $userId)->first();
                    }
                    if (empty($userDashboardLang)) {
                        $userDashboardLang = UserLanguage::where('user_id', $userId)->first();
                    }
                    if (empty($userDashboardLang)) {
                        $userDashboardLang = new UserLanguage();
                        $userDashboardLang->id = 0;
                        $userDashboardLang->user_id = $userId;
                        $userDashboardLang->name = 'English';
                        $userDashboardLang->code = 'en';
                        $userDashboardLang->is_default = 1;
                        $userDashboardLang->dashboard_default = 1;
                        $userDashboardLang->rtl = 0;
                    }

                    if ($userDashboardLang && isset($userDashboardLang->code)) {
                        Session::put('user_lang', 'user_' . $userDashboardLang->code);
                        Session::put('user_lang_' . Auth::guard('web')->user()->username, $userDashboardLang->code);
                        Session::put('userDashboardLang', $userDashboardLang->code);
                        app()->setLocale('user_' . $userDashboardLang->code);
                    }

                    // Clean up any bloated legacy per-user cookies to prevent Apache 400 Bad Request
                    if (request()->hasCookie('userDashboardLang_' . $userId)) {
                        Cookie::queue(Cookie::forget('userDashboardLang_' . $userId));
                    }

                    $uLang = null;
                    if ($userDashboardLang && isset($userDashboardLang->code)) {
                        $uLang = Language::where('code', $userDashboardLang->code)->first();
                    }
                    if (is_null($uLang)) {
                        $uLang = Language::where('is_default', 1)->first() ?? Language::first();
                    }

                    $shopSetting = UserShopSetting::where('user_id', $userId)->select('time_format')->first();

                    $be = null;
                    if ($uLang && isset($uLang->id)) {
                        $be = BasicExtended::where('language_id', $uLang->id)->select('package_features', 'cname_record_section_text', 'cname_record_section_title')->first();
                    }
                    if (!$be) {
                        $be = BasicExtended::first();
                    }

                    $adminLngLanguage = null;
                    if ($userDashboardLang && isset($userDashboardLang->code)) {
                        $adminLngLanguage = Language::where('code', $userDashboardLang->code)->first();
                    }
                    if (is_null($adminLngLanguage)) {
                        $hasDashColLang = \Illuminate\Support\Facades\Schema::hasColumn('languages', 'dashboard_default');
                        $adminLngLanguage = $hasDashColLang ? Language::where('dashboard_default', 1)->first() : Language::where('is_default', 1)->first() ?? Language::first();
                    }
                    $bss = is_object($adminLngLanguage) ? $adminLngLanguage->basic_setting : null;

                    $view->with([
                        'userBs' => $userBs,
                        'bs' => $bss,
                        'dashboard_language' => $userDashboardLang,
                        'defaultLang' => is_object($userDashboardLang) ? $userDashboardLang->code : 'en',
                        'shopSetting' => $shopSetting,
                        'package_features' => $be ? $be->package_features : json_encode([]),
                        'package' => $package,
                        'cname_record_section_text' => $be ? $be->cname_record_section_text : '',
                        'cname_record_section_title' => $be ? $be->cname_record_section_title : ''
                    ]);
                    }
            });
            View::composer(['admin.*'], function ($view) {
               
                if (session()->has('admin_lang')) {
                    $lang_code = str_replace('admin_', '', session()->get('admin_lang'));
                    $language = Language::where('code', $lang_code)->first();
                    if (empty($language)) {
                        $language = Language::where('dashboard_default', 1)->first();
                    }
                } else {
                    $language = Language::where('dashboard_default', 1)->first();
                }
                app()->setLocale('admin_' . $language->code);
                $bss = $language->basic_setting;
                // View::share(['default', $language]);
                View::share(['default' => $language, 'bss' => $bss]);
            });

            View::composer(['user-front.*'], function ($view) {
                $user = app('user');
                if (empty($user) || !is_object($user) || !isset($user->id)) {
                    return;
                }
                // change package_id in 'user_permissions'
                $this->changePreferences($user->id);

                $userCurrentLang = app('userCurrentLang');
                $keywords = (!empty($userCurrentLang) && !empty($userCurrentLang->keywords)) ? json_decode($userCurrentLang->keywords, true) : [];

                if (!empty($userCurrentLang) && isset($userCurrentLang->id) && UserMenu::where('language_id', $userCurrentLang->id)->where('user_id', $user->id)->count() > 0) {
                    $userMenus = UserMenu::where('language_id', $userCurrentLang->id)->where('user_id', $user->id)->first()->menus;
                } else {
                    $userMenus = json_encode([]);
                }
                $userBs = app('userBs');
                $userBe = app('userBe');
                $userContact = app('userContact');
                $userCurrency = app('userCurrency');
                $userLangs = app('userLangs') ?? collect([]);
                $social_medias = app('social_medias') ?? collect([]);
                $userCurrentCurr = app('userCurrentCurr');

                $currSign = is_object($userCurrentCurr) ? ($userCurrentCurr->symbol ?? '₹') : '₹';
                $currId = is_object($userCurrentCurr) ? ($userCurrentCurr->id ?? 999999) : 999999;

                if (session()->has('user_curr_' . $user->username)) {
                    session()->put('user_curr_' . $user->username, session()->get('user_curr_' . $user->username));
                    session()->put('user_curr_sign_' . $user->username, $currSign);
                } else {
                    $defaultCurr = UserCurrency::where('user_id', $user->id)->where('is_default', 1)->first();
                    if (is_null($defaultCurr)) {
                        $defaultCurr = UserCurrency::where('user_id', $user->id)->first();
                    }

                    $defCurrId = $defaultCurr ? $defaultCurr->id : $currId;
                    $defCurrSign = $defaultCurr ? $defaultCurr->symbol : $currSign;

                    session()->put('user_curr_' . $user->username, $defCurrId);
                    session()->put('user_curr_sign_' . $user->username, $defCurrSign);
                }

                $ulinks = app('ulinks') ?? collect([]);
                $header = app('header');
                $footer = app('footer');
                $categories = app('categories') ?? collect([]);
                $shop_settings = app('shop_settings');

                $packagePermissionsRaw = UserPermissionHelper::packagePermission($user->id);
                $packagePermissions = !empty($packagePermissionsRaw) ? json_decode($packagePermissionsRaw, true) : [];
                $ubs = app('userBs');

                $rtl = (!empty($userCurrentLang) && isset($userCurrentLang->rtl) && $userCurrentLang->rtl == 1) ? 1 : 0;

                $user_id = $user->id;
                $compareCount = 0;
                if (Session::get('compare')) {
                    $compare = Session::get('compare');
                    if (!is_null($compare) && is_array($compare)) {
                        $compare = array_filter($compare, function ($item) use ($user_id) {
                            return isset($item['user_id']) && $item['user_id'] == $user_id;
                        });
                    }
                    $compareCount = is_array($compare) || $compare instanceof \Countable ? count($compare) : 0;
                }

                if (!empty($user)) {
                    if (Auth::guard('customer')->check()) {
                        $wishListCount = CustomerWishList::where([['customer_id', Auth::guard('customer')->user()->id], ['user_id', $user->id]])
                            ->count();
                    } else {
                        $wishListCount = 0;
                    }
                } else {
                    $wishListCount = 0;
                }

                $cart = Session::get('cart_' . $user->username);

                $cartCount = 0;
                if ($cart) {
                    if (!is_null($cart) && is_array($cart)) {
                        $cart = array_filter($cart, function ($item) use ($user_id) {
                            return isset($item['user_id']) && $item['user_id'] == $user_id;
                        });
                    }
                    $cartCount = is_array($cart) || $cart instanceof \Countable ? count($cart) : 0;
                }

                $view->with('wishListCount', $wishListCount);
                $view->with('cartCount', $cartCount);
                $view->with('compareCount', $compareCount);
                $view->with('rtl', $rtl);
                $view->with('user', $user);
                $view->with('userBs', $userBs);
                $view->with('userBe', $userBe);
                $view->with('userContact', $userContact);
                $view->with('footer', $footer);
                $view->with('header', $header);
                $view->with('categories', $categories);
                $view->with('ulinks', $ulinks);
                $view->with('userMenus', $userMenus);
                $view->with('userCurrency', $userCurrency);
                $view->with('social_medias', $social_medias);
                $view->with('userCurrentLang', $userCurrentLang);
                $view->with('userLangs', $userLangs);
                $view->with('keywords', $keywords);
                $view->with('packagePermissions', $packagePermissions);
                $view->with('ubs', $ubs);
                $view->with('shop_settings', $shop_settings);
                $view->with('userCurrentCurr', $userCurrentCurr);
            });

            View::share('langs', $langs);
            View::share('socials', $socials);
        }
    }
}
