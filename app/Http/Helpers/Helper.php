<?php

use App\Http\Helpers\UserPermissionHelper;
use App\Models\CustomerWishList;
use App\Models\Language;
use App\Models\Page;
use App\Models\PaymentGateway;
use App\Models\User;
use App\Models\User\ProductVariation;
use App\Models\User\UserCurrency;
use App\Models\User\UserItem;
use App\Models\User\UserShopSetting;
use App\Models\User\UserItemContent;
use App\Models\User\UserItemReview;
use App\Models\User\UserPageContent;
use App\Models\User\UserPaymentGeteway;
use Carbon\Carbon;


if (!function_exists('truncateString')) {
    function truncateString($string, $maxLength)
    {
        return strlen($string) > $maxLength ? mb_substr($string, 0, $maxLength, 'UTF-8') . '...' : $string;
    }
}

if (!function_exists('resolveWebsiteBuilderImage')) {
    function resolveWebsiteBuilderImage($path, $default = null)
    {
        if (empty($path)) {
            if ($default) {
                return (str_starts_with($default, 'http://') || str_starts_with($default, 'https://') || str_starts_with($default, '//')) 
                    ? $default 
                    : asset(ltrim($default, '/'));
            }
            return asset('assets/website_builder/agency/images/placeholder.png');
        }

        $trimmed = trim($path);
        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '//')) {
            return $trimmed;
        }

        return asset(ltrim($trimmed, '/'));
    }
}



if (!function_exists('setEnvironmentValue')) {
    function setEnvironmentValue(array $values)
    {

        $envFile = app()->environmentFilePath();
        $str = file_get_contents($envFile);

        if (count($values) > 0) {
            foreach ($values as $envKey => $envValue) {

                $str .= "\n"; // In case the searched variable is in the last line without \n
                $keyPosition = strpos($str, "{$envKey}=");
                $endOfLinePosition = strpos($str, "\n", $keyPosition);
                $oldLine = substr($str, $keyPosition, $endOfLinePosition - $keyPosition);

                // If key does not exist, add it
                if (!$keyPosition || !$endOfLinePosition || !$oldLine) {
                    $str .= "{$envKey}={$envValue}\n";
                } else {
                    $str = str_replace($oldLine, "{$envKey}={$envValue}", $str);
                }
            }
        }

        $str = substr($str, 0, -1);
        if (!file_put_contents($envFile, $str)) return false;
        return true;
    }
}


if (!function_exists('replaceBaseUrl')) {
    function replaceBaseUrl($html)
    {
        $startDelimiter = 'src="';
        $endDelimiter = '/assets/front/img/summernote';
        $startDelimiterLength = strlen($startDelimiter);
        $endDelimiterLength = strlen($endDelimiter);
        $startFrom = $contentStart = $contentEnd = 0;
        while (false !== ($contentStart = strpos($html, $startDelimiter, $startFrom))) {
            $contentStart += $startDelimiterLength;
            $contentEnd = strpos($html, $endDelimiter, $contentStart);
            if (false === $contentEnd) {
                break;
            }
            $html = substr_replace($html, url('/'), $contentStart, $contentEnd - $contentStart);
            $startFrom = $contentEnd + $endDelimiterLength;
        }

        return $html;
    }
}

if (!function_exists('convertUtf8')) {
    function convertUtf8($value)
    {
        return mb_detect_encoding($value, mb_detect_order(), true) === 'UTF-8' ? $value : mb_convert_encoding($value, 'UTF-8');
    }
}

if (!function_exists('moveAiStorageImageToPublicAssets')) {
    function moveAiStorageImageToPublicAssets(string $aiUrlOrPath, string $destDir): string
    {
        $ai = trim($aiUrlOrPath);

        // strip domain if full url
        if ((str_starts_with($ai, 'http://') || str_starts_with($ai, 'https://')) && function_exists('app') && app()->bound('url')) {
            $baseUrl = url('/');
            if (str_starts_with($ai, $baseUrl)) {
                $ai = str_replace($baseUrl, '', $ai);
            }
        }

        if (!str_starts_with($ai, '/')) {
            $ai = '/' . $ai;
        }

        // expected: /storage/ai/categories/xxx.png
        if (!str_starts_with($ai, '/storage/') || str_contains($ai, '..') || str_contains($ai, "\0")) {
            throw new \RuntimeException('Invalid AI image path.');
        }

        // Convert to disk('public') path and confine strictly inside storage/app/public.
        $relative = ltrim(substr($ai, strlen('/storage/')), '/\\');
        $storageRoot = realpath(storage_path('app/public'));
        $realSource = $storageRoot ? realpath($storageRoot . DIRECTORY_SEPARATOR . $relative) : false;

        if (!$storageRoot || !$realSource || !str_starts_with($realSource, $storageRoot . DIRECTORY_SEPARATOR) || !is_file($realSource)) {
            throw new \RuntimeException('AI image file not found on server.');
        }

        $ext = strtolower((string) pathinfo($realSource, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowedExts, true)) {
            throw new \RuntimeException('Unsupported AI image file type.');
        }

        $imgInfo = @getimagesize($realSource);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (empty($imgInfo['mime']) || !in_array(strtolower((string) $imgInfo['mime']), $allowedMimes, true)) {
            throw new \RuntimeException('Invalid AI image content.');
        }

        if (!is_dir($destDir)) {
            @mkdir($destDir, 0775, true);
        }

        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) && function_exists('imagewebp') && class_exists(\App\Http\Helpers\Uploader::class)) {
            $destWebp = rtrim($destDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . time() . '_' . uniqid() . '.webp';
            if (\App\Http\Helpers\Uploader::convertToWebp($realSource, $destWebp, null, null, 82)) {
                return basename($destWebp);
            }
        }

        $filename = time() . '_' . uniqid() . '.' . $ext;
        $dest = rtrim($destDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        if (!@copy($realSource, $dest)) {
            throw new \RuntimeException('Failed to move AI image.');
        }

        return $filename;
    }
}

if (!function_exists('make_slug')) {
    function make_slug($string)
    {
        $slug = preg_replace('/\s+/u', '-', trim($string));
        $slug = str_replace("/", "", $slug);
        $slug = str_replace("?", "", $slug);
        $slug = str_replace("(", "", $slug);
        $slug = str_replace(")", "", $slug);
        $slug = str_replace("%", "", $slug);
        $slug = str_replace("&", "-", $slug);
        return mb_strtolower($slug, 'UTF-8');
    }
}

if (!function_exists('make_input_name')) {
    function make_input_name($string)
    {
        return preg_replace('/\s+/u', '_', trim($string));
    }
}

if (!function_exists('hasCategory')) {
    function hasCategory($version)
    {
        if (strpos($version, "no_category") !== false) {
            return false;
        } else {
            return true;
        }
    }
}

if (!function_exists('isDark')) {
    function isDark($version)
    {
        if (strpos($version, "dark") !== false) {
            return true;
        } else {
            return false;
        }
    }
}

if (!function_exists('slug_create')) {
    function slug_create($val)
    {
        $slug = preg_replace('/\s+/u', '-', trim($val));
        $slug = str_replace("/", "", $slug);
        $slug = str_replace("?", "", $slug);
        return mb_strtolower($slug, 'UTF-8');
    }
}

if (!function_exists('hex2rgb')) {
    function hex2rgb($colour)
    {
        if ($colour[0] == '#') {
            $colour = substr($colour, 1);
        }
        if (strlen($colour) == 6) {
            list($r, $g, $b) = array($colour[0] . $colour[1], $colour[2] . $colour[3], $colour[4] . $colour[5]);
        } elseif (strlen($colour) == 3) {
            list($r, $g, $b) = array($colour[0] . $colour[0], $colour[1] . $colour[1], $colour[2] . $colour[2]);
        } else {
            return false;
        }
        $r = hexdec($r);
        $g = hexdec($g);
        $b = hexdec($b);
        return array('red' => $r, 'green' => $g, 'blue' => $b);
    }
}

if (!function_exists('getHref')) {
    function getHref($link)
    {
        $href = "#";
        $type = is_array($link) ? ($link["type"] ?? '') : (is_string($link) ? $link : '');

        if ($type == 'home') {
            $href = \Illuminate\Support\Facades\Route::has('front.index') ? route('front.index') : url('/');
        } else if ($type == 'profiles' || $type == 'listings' || $type == 'shops') {
            $href = \Illuminate\Support\Facades\Route::has('front.user.view') ? route('front.user.view') : url('/shops');
        } else if ($type == 'pricing') {
            $href = \Illuminate\Support\Facades\Route::has('front.pricing') ? route('front.pricing') : url('/pricing');
        } else if ($type == 'faq') {
            $href = \Illuminate\Support\Facades\Route::has('front.faq.view') ? route('front.faq.view') : url('/faqs');
        } else if ($type == 'blog') {
            $href = \Illuminate\Support\Facades\Route::has('front.blogs') ? route('front.blogs') : url('/blog');
        } else if ($type == 'contact') {
            $href = \Illuminate\Support\Facades\Route::has('front.contact') ? route('front.contact') : url('/contact');
        } else if ($type == 'templates') {
            $href = \Illuminate\Support\Facades\Route::has('front.templates.view') ? route('front.templates.view') : url('/templates');
        } else if ($type == 'about') {
            $href = \Illuminate\Support\Facades\Route::has('front.about') ? route('front.about') : url('/about');
        } else if ($type == 'custom') {
            $href = empty($link["href"]) ? "#" : $link["href"];
        } else {
            $pageid = (int) $type;
            if ($pageid > 0) {
                $page = Page::find($pageid);
                if (!empty($page) && \Illuminate\Support\Facades\Route::has('front.dynamicPage')) {
                    $href = route('front.dynamicPage', [$page->slug]);
                }
            }
        }

        return $href;
    }
}

if (!function_exists('create_menu')) {
    function create_menu($arr)
    {
        echo '<ul class="sub-menu">';

        foreach ($arr["children"] as $el) {

            // determine if the class is 'submenus' or not
            $class = 'class="nav-item"';
            if (array_key_exists("children", $el)) {
                $class = 'class="nav-item submenus"';
            }
            // determine the href
            $href = getHref($el);

            echo '<li ' . $class . '>';
            echo '<a  href="' . $href . '" target="' . $el["target"] . '">' . $el["text"] . '</a>';
            if (array_key_exists("children", $el)) {
                create_menu($el);
            }
            echo '</li>';
        }
        echo '</ul>';
    }
}

if (!function_exists('format_price')) {

    function format_price($value): string
    {
        if (session()->has('lang')) {
            $currentLang = Language::where('code', session()
                ->get('lang'))
                ->first();
        } else {
            $currentLang = Language::where('is_default', 1)
                ->first();
        }
        $bex = $currentLang->basic_extended;
        if ($bex->base_currency_symbol_position == 'left') {
            return $bex->base_currency_symbol . $value;
        } else {
            return  $value . $bex->base_currency_symbol;
        }
    }
}


if (!function_exists('currency_converter')) {
    function currency_converter($value): string
    {
        $userCurrentCurr = app()->bound('userCurrentCurr') ? app('userCurrentCurr') : null;
        $userDefaultCurrency = app()->bound('userDefaultCurrency') ? app('userDefaultCurrency') : null;

        if (empty($userCurrentCurr) || empty($userDefaultCurrency) || !is_object($userCurrentCurr) || !is_object($userDefaultCurrency)) {
            return number_format((float)$value, 2, '.', '');
        }

        if ($userDefaultCurrency->id != $userCurrentCurr->id) {
            $price = $value * ($userCurrentCurr->value ?? 1);
        } else {
            $price = $value;
        }
        return number_format($price, 2, '.', '');
    }
}

if (!function_exists('currency_converter_shipping')) {

    function currency_converter_shipping($value, $shipping_id): string
    {
        $userCurrentCurr = app()->bound('userCurrentCurr') ? app('userCurrentCurr') : null;
        $userDefaultCurrency = app()->bound('userDefaultCurrency') ? app('userDefaultCurrency') : null;

        if (empty($userCurrentCurr) || empty($userDefaultCurrency) || !is_object($userCurrentCurr) || !is_object($userDefaultCurrency)) {
            return round((float)$value, 2);
        }

        if ($userDefaultCurrency->id != $userCurrentCurr->id) {
            $price = $value * ($userCurrentCurr->value ?? 1);
        } else {
            $price = $value;
        }
        return round($price, 2);
    }
}

if (!function_exists('change_curreny_value')) {
    function change_curreny_value($value, $id, $previous_currency_id)
    {
        $currency = UserCurrency::where('id', $id)->first();
        $previous_currency = UserCurrency::where('id', $previous_currency_id)->first();

        //if selected currency and current currency not equal
        if ($currency->id != $previous_currency_id) {
            if ($previous_currency->is_default == 1) {
                $price = $value * $currency->value;
            } else {
                $price = $value / $previous_currency->value;
            }
        } else {
            $price = $value;
        }
        return round($price, 2);
    }
}

if (!function_exists('currency_sign')) {

    function currency_sign(): string
    {
        $userCurrentCurr = app()->bound('userCurrentCurr') ? app('userCurrentCurr') : null;
        if (empty($userCurrentCurr) || !is_object($userCurrentCurr)) {
            return '₹';
        }
        return $userCurrentCurr->symbol ?? '₹';
    }
}

if (!function_exists('currency_value')) {

    function currency_value(): string
    {
        $userCurrentCurr = app()->bound('userCurrentCurr') ? app('userCurrentCurr') : null;
        if (empty($userCurrentCurr) || !is_object($userCurrentCurr)) {
            return '1';
        }
        return $userCurrentCurr->value ?? '1';
    }
}

if (!function_exists('currency_converter_user')) {

    function currency_converter_user($value, $currency_id): string
    {
        if (empty($value)) {
            $value = 0;
        }
        $data = UserCurrency::where('is_default', 1)->where('user_id',  Auth::guard('web')->user()->id)->first();
        $userCurrentCurrID = $data->id;
        $userCurrentCurrValue = $data->value;

        $order_curr  = UserCurrency::where('id', $currency_id)->first();

        if ($currency_id != $userCurrentCurrID) {
            $price = ($value / $order_curr->value) * $userCurrentCurrValue;
            $price_new = number_format($price, 2);
        } else {
            $price_new = $value;
        }

        return $price_new;
    }
}

if (!function_exists('currency_sign_user')) {

    function currency_sign_user(): string
    {
        $data = UserCurrency::where('is_default', 1)->where('user_id',  Auth::guard('web')->user()->id)->first();
        $sign = $data->symbol;
        return $sign;
    }
}
if (!function_exists('user_currency')) {

    function user_currency($id)
    {
        $user_id = getUser()->id;
        $data = UserCurrency::where('id', $id)->select('symbol', 'symbol_position', 'user_id')->first();

        if (is_null($data) || $data->user_id != $user_id) {
            $data = UserCurrency::where([['is_default', 1], ['user_id', $user_id]])->select('symbol', 'symbol_position', 'user_id')->first();
        }
        return $data;
    }
}
if (!function_exists('symbolPrice')) {
    function symbolPrice($position, $symbol, $price)
    {
        if ($symbol == '$') {
            $symbol = '₹';
        }
        if ($position == 'left') {
            $value = $symbol . $price;
        } else {
            $value = $price . $symbol;
        }

        return $value;
    }
}

if (!function_exists('textPrice')) {
    function textPrice($position, $text, $price)
    {
        if ($text == 'USD') {
            $text = 'INR';
        }
        if ($text == '$') {
            $text = '₹';
        }
        if ($position == 'left') {
            $value = $text . ' ' . $price;
        } else {
            $value = $price . ' ' . $text;
        }

        return $value;
    }
}

if (!function_exists('currencyPrice')) {

    function currencyPrice($currency_id, $price)
    {
        $currency = UserCurrency::where('id', $currency_id)->first();
        if ($currency) {
            $symbol = $currency->symbol;
            if ($symbol == '$') {
                $symbol = '₹';
            }
            if ($currency->symbol_position == 'left') {
                $value = $symbol . $price;
            } else {
                $value = $price . $symbol;
            }
            return $value;
        }
    }
}

if (!function_exists('currencyTextPrice')) {

    function currencyTextPrice($currency_id, $price)
    {
        $currency = UserCurrency::where('id', $currency_id)->first();
        if ($currency) {
            $text = $currency->text;
            if ($text == 'USD') {
                $text = 'INR';
            }
            if ($currency->text_position == 'left') {
                $value = $text . ' ' . $price;
            } else {
                $value = $price . ' ' . $text;
            }
            return $value;
        }
    }
}

if (!function_exists('userSymbolPrice')) {

    function userSymbolPrice($price, $position, $symbol)
    {
        if (is_null($price)) {
            $price = 0;
        }
        if ($symbol == '$') {
            $symbol = '₹';
        }
        if ($position == 'left') {
            $value = $symbol . $price;
        } else {
            $value = $price . $symbol;
        }
        return $value;
    }
}



if (!function_exists('getUserHref')) {
    function getUserHref($link, $lang_id = null)
    {
        $href = "#";
        if ($link["type"] == 'home') {
            $href = route('front.user.detail.view', getParam());
        } else if ($link["type"] == 'blog') {
            $href = route('front.user.blogs', getParam());
        } else if ($link["type"] == 'contact') {
            $href = route('front.user.contact', getParam());
        } else if ($link["type"] == 'about') {
            $href = route('front.user.about', getParam());
        } else if ($link["type"] == 'faq') {
            $href = route('front.user.faq', getParam());
        } else if ($link["type"] == 'shop') {
            $href = route('front.user.shop', getParam());
        } else if ($link["type"] == 'custom') {
            if (empty($link["href"])) {
                $href = "#";
            } else {
                $href = $link["href"];
            }
        } else {
            $pageid = (int)$link["type"];
            $page = UserPageContent::where([['page_id', $pageid], ['language_id', $lang_id]])->first();
            if (!empty($page) && !empty($page->slug)) {
                $params = ['slug' => $page->slug];
                $userParam = getParam();
                if (!empty($userParam)) {
                    $params['username'] = $userParam;
                }
                try {
                    $href = route('front.user.custom.page', $params);
                } catch (\Throwable $e) {
                    try {
                        $href = route('front.dynamicPage', $params);
                    } catch (\Throwable $e2) {
                        $href = url('/page/' . $page->slug);
                    }
                }
            } else {
                $href = "#";
            }
        }
        return $href;
    }
}

if (!function_exists('currency_converter_customer')) {

    function currency_converter_customer($value, $order_currency_id): string
    {
        if (empty($value)) {
            $value = 0;
        }
        $userCurrentCurr = app()->bound('userCurrentCurr') ? app('userCurrentCurr') : null;
        if (empty($userCurrentCurr) || !is_object($userCurrentCurr) || empty($userCurrentCurr->id)) {
            return (string) round((float)$value, 2);
        }

        $data = UserCurrency::find($userCurrentCurr->id);
        if (empty($data)) {
            return (string) round((float)$value, 2);
        }
        $userCurrentCurrID    = $data->id;
        $userCurrentCurrValue = $data->value;

        $order_curr = UserCurrency::where('id', $order_currency_id)->first();

        if ($order_currency_id != $userCurrentCurrID && !empty($order_curr)) {
            $price     = ($value / ($order_curr->value ?: 1)) * $userCurrentCurrValue;
            $price_new = round($price, 2);
        } else {
            $price_new = $value;
        }

        return $price_new;
    }
}

if (!function_exists('reviewCount')) {

    function reviewCount($id)
    {
        $data = UserItemReview::where('item_id', $id)->count();
        return $data;
    }
}


if (!function_exists('attachAgencyProducts')) {
    function attachAgencyProducts($agency, $pdo = null, $dbName = null)
    {
        if (empty($agency) || empty($agency->id)) {
            return $agency;
        }

        $agencyHost = strtolower(str_replace(['https://', 'http://', 'www.'], '', $agency->custom_domain ?? request()->getHost()));
        $agencyHost = preg_replace('/^(launchshop|checkout|app|www|websitebuilder|website-builder)\./i', '', $agencyHost);
        $scheme = (request()->secure() || str_contains(request()->fullUrl(), 'https://')) ? 'https://' : 'http://';

        $products = [];
        if (!$pdo && !$dbName) {
            try {
                $cpanelUser = env('CPANEL_USER', 'nooryak');
                $dbNameCand = env('SASS_ADMIN_DB') ?: env('DB_DATABASE_admin', "{$cpanelUser}_Sass_admindb");
                $dbHostCand = env('SASS_ADMIN_DB_HOST', '127.0.0.1');
                $dbPortCand = env('SASS_ADMIN_DB_PORT', '3306');
                $userPairs = array_values(array_filter([
                    ['user' => (string)config('database.connections.mysql.username'), 'pass' => (string)config('database.connections.mysql.password')],
                    ['user' => env('DB_USERNAME'), 'pass' => env('DB_PASSWORD', '')],
                    ['user' => env('SASS_ADMIN_DB_USER') ?: env('DB_USERNAME_admin'), 'pass' => env('SASS_ADMIN_DB_PASS') ?: env('DB_PASSWORD_admin', '')],
                    ['user' => 'root', 'pass' => ''],
                ], function($item) { return !empty($item['user']) || $item['user'] === ''; }));

                $candDbs = array_unique(array_filter([$dbNameCand, strtolower($dbNameCand), "{$cpanelUser}_sass_admindb", "{$cpanelUser}_Sass_admindb", 'sass_admin']));
                foreach ($candDbs as $cdb) {
                    foreach ($userPairs as $pair) {
                        try {
                            $pdo = new \PDO("mysql:host={$dbHostCand};port={$dbPortCand};dbname={$cdb};charset=utf8mb4", $pair['user'], $pair['pass'], [\PDO::ATTR_TIMEOUT => 2]);
                            if ($pdo) break 2;
                        } catch (\Throwable $e) {}
                    }
                }
            } catch (\Throwable $e) {}
        }

        try {
            if ($pdo) {
                $stmt = $pdo->prepare("
                    SELECT p.id, p.name, p.slug, p.tagline, p.description, p.icon, p.app_url, ap.db_name, ap.status as agency_product_status
                    FROM agency_products ap
                    JOIN products p ON p.id = ap.product_id
                    WHERE ap.agency_id = ? AND ap.status = 'enabled' AND p.is_active = 1
                ");
                $stmt->execute([$agency->id]);
                $products = $stmt->fetchAll(\PDO::FETCH_OBJ);
            } elseif ($dbName) {
                $products = \Illuminate\Support\Facades\DB::table("{$dbName}.agency_products as ap")
                    ->join("{$dbName}.products as p", "p.id", "=", "ap.product_id")
                    ->where("ap.agency_id", $agency->id)
                    ->where("ap.status", "enabled")
                    ->where("p.is_active", 1)
                    ->select("p.id", "p.name", "p.slug", "p.tagline", "p.description", "p.icon", "p.app_url", "ap.db_name", "ap.status as agency_product_status")
                    ->get()
                    ->toArray();
            }
        } catch (\Throwable $e) {
            // fallback
        }

        // If no products found in agency_products, try to fetch all active products as default
        if (empty($products)) {
            try {
                if ($pdo) {
                    $stmt = $pdo->query("SELECT id, name, slug, tagline, description, icon, app_url FROM products WHERE is_active = 1");
                    $products = $stmt->fetchAll(\PDO::FETCH_OBJ);
                } elseif ($dbName) {
                    $products = \Illuminate\Support\Facades\DB::table("{$dbName}.products")
                        ->where("is_active", 1)
                        ->get()
                        ->toArray();
                }
            } catch (\Throwable $e) {}
        }

        if (empty($products)) {
            $products = [
                (object)[
                    'id' => 1,
                    'name' => 'E-Commerce Builder (EcomBuilder)',
                    'slug' => 'ecombuilder',
                    'tagline' => 'Create stunning e-commerce stores with automated order & CRM tools in minutes.',
                ],
                (object)[
                    'id' => 2,
                    'name' => 'Website Builder',
                    'slug' => 'websitebuilder',
                    'tagline' => 'Create stunning websites & digital agency portals in minutes with AI templates.',
                ],
                (object)[
                    'id' => 3,
                    'name' => 'WhatsApp Automation & Bulk Sender',
                    'slug' => 'whatsappbulk',
                    'tagline' => 'Automate customer messaging, bulk campaigns & AI chatbot flows in minutes.',
                ]
            ];
        }

        foreach ($products as &$prod) {
            $slugClean = is_object($prod) ? strtolower(trim($prod->slug ?? '')) : strtolower(trim($prod['slug'] ?? ''));
            if ($slugClean === 'website-builder') {
                $slugClean = 'websitebuilder';
            }
            if ($slugClean === 'launchshop' || $slugClean === 'ecom-builder') {
                $slugClean = 'ecombuilder';
            }
            $targetUrl = "{$scheme}{$slugClean}.{$agencyHost}";
            if (is_object($prod)) {
                $prod->url = $targetUrl;
            } else {
                $prod['url'] = $targetUrl;
            }
        }

        $agency->purchased_products = $products;
        return $agency;
    }
}


if (!function_exists('getAgencyFromHost')) {
    function getAgencyFromHost($host = null)
    {
        if (empty($host)) {
            $host = request()->getHost() ?: ($_SERVER['HTTP_HOST'] ?? '');
        }

        $rawHost = strtolower(trim((string)$host));
        $rawHost = preg_replace('/:\d+$/', '', $rawHost);
        $rawHost = preg_replace('/^www\./i', '', $rawHost);

        $cleanHost = preg_replace('/^(launchshop|checkout|app|www|websitebuilder|website-builder|whatsappbulk|whatsapp-bulk|whatsapp|wa|ecombuilder|ecom-builder)\./i', '', $rawHost);

        $platformBaseHosts = [
            'saasreselling.com',
            'www.saasreselling.com',
            'localhost',
            '127.0.0.1'
        ];
        if (function_exists('platformBaseHosts')) {
            $platformBaseHosts = array_values(array_unique(array_merge($platformBaseHosts, platformBaseHosts())));
        }

        $rootHost = $cleanHost;
        $subSlug = explode('.', $cleanHost)[0];

        $userPairs = array_values(array_filter([
            ['user' => 'nooryak_sassadmindbuser', 'pass' => 'MySecretPass123!'],
            ['user' => trim((string)(env('DB_USERNAME_admin') ?: env('SASS_ADMIN_DB_USER'))), 'pass' => trim((string)(env('DB_PASSWORD_admin', '') ?: env('SASS_ADMIN_DB_PASS', '')))],
            ['user' => (string)config('database.connections.mysql.username'), 'pass' => (string)config('database.connections.mysql.password')],
            ['user' => env('DB_USERNAME'), 'pass' => env('DB_PASSWORD', '')],
            ['user' => 'root', 'pass' => ''],
        ], function($item) { return !empty($item['user']) || $item['user'] === ''; }));

        $dbHost = env('SASS_ADMIN_DB_HOST', env('DB_HOST', '127.0.0.1'));
        $dbPort = env('SASS_ADMIN_DB_PORT', env('DB_PORT', '3306'));

        $dbName = env('SASS_ADMIN_DB') ?: env('DB_DATABASE_admin', 'sass_admin');
        $cpanelUser = env('CPANEL_USER', 'nooryak');
        $dbNameCandidates = array_values(array_unique(array_filter([
            "{$cpanelUser}_Sass_admindb",
            "{$cpanelUser}_sass_admindb",
            'nooryak_Sass_admindb',
            'nooryak_sass_admindb',
            $dbName,
            strtolower($dbName),
            'sass_admin',
        ])));

        foreach ($dbNameCandidates as $candDb) {
                foreach ($userPairs as $pair) {
                    try {
                        $dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$candDb};charset=utf8mb4";
                        $pdo = new \PDO($dsn, $pair['user'], $pair['pass'], [
                            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_OBJ,
                            \PDO::ATTR_TIMEOUT            => 1,
                        ]);

                        $stmt = $pdo->prepare("SELECT * FROM agencies WHERE custom_domain = ? OR custom_domain = ? OR custom_domain = ? OR custom_domain = ? OR custom_domain = ? OR custom_domain LIKE ? OR slug = ? OR slug = ? LIMIT 1");
                        $stmt->execute([
                            $cleanHost,
                            $rootHost,
                            "https://{$cleanHost}",
                            "http://{$cleanHost}",
                            "https://{$rootHost}",
                            "%{$rootHost}%",
                            $cleanHost,
                            $subSlug
                        ]);
                        $agency = $stmt->fetch(\PDO::FETCH_OBJ);
                        if ($agency) {
                            return attachAgencyProducts($agency, $pdo, $candDb);
                        }

                        // Agency resolved dynamically via query above
                    } catch (\Throwable $e) {
                        // try next candidate
                    }
                }
            }

        // If no agency matched and host is platform base host, return null
        if (in_array($cleanHost, $platformBaseHosts, true)) {
            return null;
        }

        // 2. Cross-db prefix query via Laravel DB facade
        try {
            $agency = \Illuminate\Support\Facades\DB::table("{$dbName}.agencies")
                ->where(function ($q) use ($cleanHost, $rootHost, $subSlug) {
                    $q->where('custom_domain', $cleanHost)
                      ->orWhere('custom_domain', $rootHost)
                      ->orWhere('custom_domain', 'www.' . $cleanHost)
                      ->orWhere('custom_domain', 'https://' . $cleanHost)
                      ->orWhere('custom_domain', 'http://' . $cleanHost)
                      ->orWhere('custom_domain', 'LIKE', "%{$rootHost}%")
                      ->orWhere('slug', $cleanHost)->orWhere('slug', $subSlug);
                })
                ->first();

            if ($agency) {
                return attachAgencyProducts($agency, null, $dbName);
            }
        } catch (\Throwable $e) {
            // fallback
        }

        // 3. Try default DB agencies table
        try {
            $agency = \Illuminate\Support\Facades\DB::table('agencies')
                ->where(function ($q) use ($cleanHost, $rootHost, $subSlug) {
                    $q->where('custom_domain', $cleanHost)
                      ->orWhere('custom_domain', $rootHost)
                      ->orWhere('custom_domain', 'www.' . $cleanHost)
                      ->orWhere('custom_domain', 'https://' . $cleanHost)
                      ->orWhere('custom_domain', 'http://' . $cleanHost)
                      ->orWhere('custom_domain', 'LIKE', "%{$rootHost}%")
                      ->orWhere('slug', $cleanHost)->orWhere('slug', $subSlug);
                })
                ->first();

            if ($agency) {
                return attachAgencyProducts($agency, null, null);
            }
        } catch (\Throwable $e) {
            // fallback
        }

        return null;
    }
}

if (!function_exists('isAgencyDomain')) {
    function isAgencyDomain($host = null)
    {
        $agency = getAgencyFromHost($host);
        return !empty($agency);
    }
}

if (!function_exists('normalizeWbHost')) {
    function normalizeWbHost($host = null)
    {
        $clean = strtolower(trim((string) $host));
        $clean = preg_replace('#^https?://#', '', $clean);
        $clean = preg_replace('#^www\.#', '', $clean);
        $clean = preg_replace('/:\d+$/', '', $clean);
        $clean = explode('/', $clean)[0] ?? $clean;
        $clean = rtrim($clean, '.');
        return $clean;
    }
}

if (!function_exists('wbHostsMatch')) {
    function wbHostsMatch($stored, $requestHost)
    {
        $a = normalizeWbHost($stored);
        $b = normalizeWbHost($requestHost);
        return $a !== '' && $b !== '' && $a === $b;
    }
}

if (!function_exists('isLaunchShopCustomDomain')) {
    function isLaunchShopCustomDomain($host = null)
    {
        if (request() && request()->attributes->get('is_launchshop_custom_domain')) {
            return true;
        }

        if (app()->bound('is_launchshop_custom_domain') && app('is_launchshop_custom_domain')) {
            return true;
        }

        if (empty($host)) {
            $host = request()->getHost() ?: ($_SERVER['HTTP_HOST'] ?? '');
        }

        $cleanHost = strtolower(trim((string) $host));
        $cleanHost = preg_replace('/^https?:\/\//i', '', $cleanHost);
        $cleanHost = preg_replace('/^www\./i', '', $cleanHost);
        $cleanHost = preg_replace('/:\d+$/', '', $cleanHost);

        if (empty($cleanHost)) {
            return false;
        }

        $envHost = strtolower((string) env('WEBSITE_HOST', ''));
        $appHost = strtolower((string) parse_url(env('APP_URL', ''), PHP_URL_HOST));
        $reqHost = request() ? strtolower(preg_replace('/^www\./', '', request()->getHost())) : '';

        $tenantBaseHosts = array_values(array_unique(array_filter([
            'localhost',
            '127.0.0.1',
            $envHost,
            $appHost,
            $reqHost,
        ])));

        if (in_array($cleanHost, $tenantBaseHosts, true)) {
            return false;
        }

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('user_custom_domains')) {
                $exists = \Illuminate\Support\Facades\DB::table('user_custom_domains')
                    ->where('status', 1)
                    ->where(function ($q) use ($cleanHost) {
                        $q->where('requested_domain', $cleanHost)
                          ->orWhere('requested_domain', 'www.' . $cleanHost)
                          ->orWhere('requested_domain', 'http://' . $cleanHost)
                          ->orWhere('requested_domain', 'https://' . $cleanHost)
                          ->orWhere('requested_domain', 'http://www.' . $cleanHost)
                          ->orWhere('requested_domain', 'https://www.' . $cleanHost);
                    })
                    ->exists();

                if ($exists) {
                    return true;
                }
            }
        } catch (\Throwable $e) {}

        return false;
    }
}

if (!function_exists('isWbAgencyCustomDomain')) {
    function isWbAgencyCustomDomain($host = null)
    {
        if (request() && request()->attributes->get('is_launchshop_custom_domain')) {
            return null;
        }

        if (app()->bound('is_launchshop_custom_domain') && app('is_launchshop_custom_domain')) {
            return null;
        }

        if (empty($host)) {
            $host = request()->getHost() ?: ($_SERVER['HTTP_HOST'] ?? '');
        }

        if (function_exists('isLaunchShopCustomDomain') && isLaunchShopCustomDomain($host)) {
            return null;
        }

        $rawHost = strtolower(trim((string) $host));
        $reqHost = strtolower(trim((string) request()->getHost()));
        if (str_starts_with($rawHost, 'launchshop.') || str_starts_with($reqHost, 'launchshop.') || str_starts_with($rawHost, 'ecombuilder.') || str_starts_with($reqHost, 'ecombuilder.') || str_starts_with($rawHost, 'ecom-builder.') || str_starts_with($reqHost, 'ecom-builder.')) {
            return null;
        }

        $clean = normalizeWbHost($host);
        if (empty($clean)) return null;

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('wb_agency_settings')) {
                $rows = \Illuminate\Support\Facades\DB::table('wb_agency_settings')
                    ->whereNotNull('custom_domain')
                    ->where('custom_domain', '!=', '')
                    ->orderBy('updated_at', 'desc')
                    ->get();

                $fallback = null;
                foreach ($rows as $row) {
                    if (!wbHostsMatch($row->custom_domain ?? '', $clean)) {
                        continue;
                    }
                    if ((int) ($row->custom_domain_status ?? 0) === 1) {
                        return $row;
                    }
                    if (!$fallback) {
                        $fallback = $row;
                    }
                }
                if ($fallback) {
                    return $fallback;
                }
            }
        } catch (\Throwable $e) {}

        return null;
    }
}

if (!function_exists('getParam')) {
    function getParam()
    {
        $cleanHost = preg_replace('/:\d+$/', '', preg_replace('/^www\./i', '', strtolower(request()->getHost() ?: ($_SERVER['HTTP_HOST'] ?? ''))));
        $tenantBaseHosts = ['saasreselling.com', 'saasreselling.in', 'launchshop.in', 'launchshop.top', 'localhost', '127.0.0.1'];
        $isCustomDomain = !empty(request()->attributes->get('is_launchshop_custom_domain'))
            || (function_exists('isLaunchShopCustomDomain') && isLaunchShopCustomDomain($cleanHost))
            || (!empty($cleanHost)
                && !in_array($cleanHost, $tenantBaseHosts)
                && !str_ends_with($cleanHost, '.saasreselling.com')
                && !str_ends_with($cleanHost, '.saasreselling.in')
                && !str_ends_with($cleanHost, '.launchshop.in')
                && !str_ends_with($cleanHost, '.launchshop.top'));

        if ($isCustomDomain) {
            return null;
        }

        if (app()->bound('user') && !empty(app('user')->username)) {
            return strtolower(app('user')->username);
        }

        try {
            $routeUsername = request()->route ? request()->route('username') : null;
            if (!empty($routeUsername)) {
                return strtolower($routeUsername);
            }
        } catch (\Throwable $e) {}

        $adminPrefixReserved = strtolower(trim((string) config('app.admin_prefix', 'nrk-ctrl-94m2x'), '/'));
        $reservedKeywords = ['admin', 'user', 'front', 'api', 'login', 'register', 'checkout', 'templates', 'shops', 'pricing', 'blogs', 'contact', 'faqs', 'whitelabel-panel', 'master', 'product', 'cart', 'shop', 'page', 'about', 'privacy-policy', 'terms-and-conditions', 'terms-conditions', 'refund-policy', 'shipping-policy', $adminPrefixReserved, 'subscription-test', 'subscription_test', 'www', 'app', 'ecombuilder', 'ecom-builder', 'websitebuilder', 'website-builder', 'whatsapp', 'whatsappbulk', 'mail'];

        foreach ($tenantBaseHosts as $baseHost) {
            if (!empty($baseHost) && str_ends_with($cleanHost, '.' . $baseHost) && $cleanHost !== $baseHost) {
                $sub = explode('.', $cleanHost)[0] ?? null;
                if (!empty($sub) && !in_array(strtolower($sub), $reservedKeywords)) {
                    return strtolower($sub);
                }
            }
        }

        $user = getUser();
        if (!empty($user) && !empty($user->username)) {
            return strtolower($user->username);
        }

        $parsedUrl = parse_url(url()->current());
        $currentPath = $parsedUrl['path'] ?? '/';
        $pathSegments = explode('/', trim($currentPath, '/'));
        $firstSegment = $pathSegments[0] ?? null;

        if (!empty($firstSegment) && !in_array(strtolower($firstSegment), $reservedKeywords)) {
            return strtolower(urldecode($firstSegment));
        }

        return 'default';
    }
}

// checks if 'current package has subdomain ?'

if (!function_exists('cPackageHasSubdomain')) {
    function cPackageHasSubdomain($user)
    {
        if (empty($user) || !is_object($user) || empty($user->id)) {
            return false;
        }
        if (!empty($user->preview_template)) {
            return true;
        }
        $currPackageFeatures = UserPermissionHelper::packagePermission($user->id);
        $currPackageFeatures = json_decode($currPackageFeatures, true);

        if (empty($currPackageFeatures) || !is_array($currPackageFeatures)) {
            return true;
        }
        return true;
    }
}

if (!function_exists('cPackageHasCdomain')) {
    function cPackageHasCdomain($user)
    {
        if (empty($user) || !is_object($user) || empty($user->id)) {
            return false;
        }
        if (!empty($user->preview_template)) {
            return true;
        }
        $currPackageFeatures = UserPermissionHelper::packagePermission($user->id);
        $currPackageFeatures = json_decode($currPackageFeatures, true);

        if (empty($currPackageFeatures) || !is_array($currPackageFeatures)) {
            return true;
        }
        return true;
    }
}

if (!function_exists('normalizeRequestHost')) {
    function normalizeRequestHost($host = null)
    {
        if (empty($host)) {
            $host = $_SERVER['HTTP_HOST'] ?? (string) env('WEBSITE_HOST', 'localhost');
        }

        $host = strtolower(trim((string) $host));
        $host = preg_replace('/^https?:\/\//i', '', $host);
        $host = explode('/', $host)[0];
        $host = explode(':', $host)[0];
        $host = preg_replace('/^(launchshop|checkout|app|www|websitebuilder|website-builder|whatsappbulk|whatsapp-bulk|whatsapp|wa|ecombuilder|ecom-builder)\./i', '', $host);

        return trim($host, './ ');
    }
}

if (!function_exists('platformBaseHosts')) {
    function platformBaseHosts()
    {
        return array_values(array_unique(array_filter([
            strtolower((string) env('WEBSITE_HOST', '')),
            'saasreselling.com',
            'localhost',
            '127.0.0.1',
        ], function ($host) {
            return !empty($host) && $host !== 'com';
        })));
    }
}

if (!function_exists('isPlatformMainHost')) {
    function isPlatformMainHost($host = null)
    {
        return in_array(normalizeRequestHost($host), platformBaseHosts(), true);
    }
}

if (!function_exists('getTenantLanguageUrl')) {
    function getTenantLanguageUrl($code)
    {
        $user = getUser() ?? (app()->bound('user') ? app('user') : null);
        $cleanHost = preg_replace('/^www\./i', '', strtolower(request()->getHost() ?: ''));
        $tenantBaseHosts = ['saasreselling.com', 'saasreselling.in', 'localhost', '127.0.0.1'];

        $isCustomDomain = !empty(request()->attributes->get('is_launchshop_custom_domain'))
            || (function_exists('isLaunchShopCustomDomain') && isLaunchShopCustomDomain($cleanHost))
            || (!in_array($cleanHost, $tenantBaseHosts) && !str_ends_with($cleanHost, '.saasreselling.com') && !str_ends_with($cleanHost, '.saasreselling.in'));

        if ($isCustomDomain) {
            return url('/changelanguage/' . $code);
        }

        if (!empty($user) && !empty($user->username)) {
            return url('/' . $user->username . '/changelanguage/' . $code);
        }

        return url('/changelanguage/' . $code);
    }
}

if (!function_exists('getTenantCurrencyUrl')) {
    function getTenantCurrencyUrl($id)
    {
        $user = getUser() ?? (app()->bound('user') ? app('user') : null);
        $cleanHost = preg_replace('/^www\./i', '', strtolower(request()->getHost() ?: ''));
        $tenantBaseHosts = ['saasreselling.com', 'saasreselling.in', 'localhost', '127.0.0.1'];

        $isCustomDomain = !empty(request()->attributes->get('is_launchshop_custom_domain'))
            || (function_exists('isLaunchShopCustomDomain') && isLaunchShopCustomDomain($cleanHost))
            || (!in_array($cleanHost, $tenantBaseHosts) && !str_ends_with($cleanHost, '.saasreselling.com') && !str_ends_with($cleanHost, '.saasreselling.in'));

        if ($isCustomDomain) {
            return url('/changecurrency/' . $id);
        }

        if (!empty($user) && !empty($user->username)) {
            return url('/' . $user->username . '/changecurrency/' . $id);
        }

        return url('/changecurrency/' . $id);
    }
}

if (!function_exists('isPlatformSubdomainHost')) {
    function isPlatformSubdomainHost($host = null)
    {
        $cleanHost = normalizeRequestHost($host);
        foreach (platformBaseHosts() as $baseHost) {
            if (empty($baseHost) || $cleanHost === $baseHost) {
                continue;
            }
            if (substr_count($baseHost, '.') < 1) {
                continue;
            }
            if (str_ends_with($cleanHost, '.' . $baseHost)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('customDomainHostVariants')) {
    function customDomainHostVariants($host = null)
    {
        $cleanHost = normalizeRequestHost($host);
        if (empty($cleanHost)) {
            return [];
        }

        return array_values(array_unique([
            $cleanHost,
            'www.' . $cleanHost,
            'http://' . $cleanHost,
            'https://' . $cleanHost,
            'http://www.' . $cleanHost,
            'https://www.' . $cleanHost,
            $cleanHost . '/',
            'www.' . $cleanHost . '/',
        ]));
    }
}

if (!function_exists('findShopUserByCustomDomain')) {
    function findShopUserByCustomDomain($host = null)
    {
        $cleanHost = normalizeRequestHost($host);
        if (empty($cleanHost) || isPlatformMainHost($cleanHost) || isAgencyDomain($cleanHost)) {
            return null;
        }

        $variants = customDomainHostVariants($cleanHost);
        $mainDb = env('DB_DATABASE');
        $currentDb = config('database.connections.mysql.database');
        $origUser = config('database.connections.mysql.username');
        $origPass = config('database.connections.mysql.password');
        $switchedToMain = false;

        try {
            if (!empty($mainDb) && $currentDb !== $mainDb) {
                \Illuminate\Support\Facades\DB::purge('mysql');
                config(['database.connections.mysql.database' => $mainDb]);
                \Illuminate\Support\Facades\DB::reconnect('mysql');
                $switchedToMain = true;
            }

            $domainRow = \Illuminate\Support\Facades\DB::table('user_custom_domains')
                ->where(function ($q) use ($cleanHost, $variants) {
                    $q->whereIn('requested_domain', $variants)
                        ->orWhereIn('current_domain', $variants)
                        ->orWhereRaw('LOWER(TRIM(BOTH "/" FROM TRIM(REPLACE(REPLACE(REPLACE(requested_domain, "https://", ""), "http://", ""), "www.", "")))) = ?', [$cleanHost])
                        ->orWhereRaw('LOWER(TRIM(BOTH "/" FROM TRIM(REPLACE(REPLACE(REPLACE(current_domain, "https://", ""), "http://", ""), "www.", "")))) = ?', [$cleanHost]);
                })
                ->whereIn('status', [0, 1, '0', '1'])
                ->orderByRaw("CASE WHEN status = 1 OR status = '1' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->first();

            if ($domainRow && !empty($domainRow->user_id)) {
                $user = \App\Models\User::find($domainRow->user_id);
                if ($user) {
                    return $user;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Custom domain lookup failed: ' . $e->getMessage());
        }

        if ($switchedToMain) {
            try {
                \Illuminate\Support\Facades\DB::purge('mysql');
                config([
                    'database.connections.mysql.database' => $currentDb,
                    'database.connections.mysql.username' => $origUser,
                    'database.connections.mysql.password' => $origPass,
                ]);
                \Illuminate\Support\Facades\DB::reconnect('mysql');
            } catch (\Throwable $e) {
                // keep main connection if restore fails
            }
        }

        return null;
    }
}

if (!function_exists('isShopCustomDomainHost')) {
    function isShopCustomDomainHost($host = null)
    {
        return !empty(findShopUserByCustomDomain($host));
    }
}



if (!function_exists('getUser')) {

    function getUser()
    {
        // ── Resolve the real request host ────────────────────────────────────
        $requestHost = isset($_SERVER['HTTP_HOST'])
            ? strtolower(str_replace('www.', '', $_SERVER['HTTP_HOST']))
            : strtolower(str_replace('www.', '', (string) env('WEBSITE_HOST', 'localhost')));

        try {
            $requestPath = '/' . ltrim(app('request')->path(), '/');
        } catch (\Exception $e) {
            $requestPath = $_SERVER['REQUEST_URI'] ?? '/';
            if (($q = strpos($requestPath, '?')) !== false) {
                $requestPath = substr($requestPath, 0, $q);
            }
            foreach (['/public/', '/public'] as $prefix) {
                if (strpos($requestPath, $prefix) === 0) {
                    $requestPath = substr($requestPath, strlen($prefix) - 1);
                    break;
                }
            }
            $appPath = parse_url(env('APP_URL'), PHP_URL_PATH) ?? '';
            if (!empty($appPath) && strpos($requestPath, $appPath) === 0) {
                $requestPath = substr($requestPath, strlen($appPath));
            }
        }

        $pathSegments      = explode('/', trim($requestPath, '/'));
        $usernameFromPath  = $pathSegments[0] ?? null;

        // Dynamically add root domain of current host
        $hostParts = explode('.', $requestHost);
        $dynamicRootHost = count($hostParts) > 1 ? implode('.', array_slice($hostParts, 1)) : $requestHost;

        $envHost = strtolower((string) env('WEBSITE_HOST', ''));
        $appHost = strtolower((string) parse_url(env('APP_URL', ''), PHP_URL_HOST));

        $subdomainBaseHosts = array_values(array_unique(array_filter([
            $envHost,
            $appHost,
            $dynamicRootHost,
            $requestHost,
        ])));

        $adminPrefixReserved = strtolower(trim((string) config('app.admin_prefix', 'nrk-ctrl-94m2x'), '/'));
        $reservedKeywords = [
            'admin', 'user', 'front', 'api', 'login', 'register', 'checkout',
            'templates', 'shops', 'pricing', 'blogs', 'contact', 'faqs',
            'whitelabel-panel', 'master', 'product', 'cart', 'shop', 'page',
            'about', 'privacy-policy', 'terms-and-conditions', 'terms-conditions',
            'refund-policy', 'shipping-policy', 'assets', 'storage',
            'favicon.ico', 'sitemap.xml', 'robots.txt', 'public',
            $adminPrefixReserved, 'subscription-test', 'subscription_test',
        ];

        // ── CASE 1: path-based tenant ─────────────────────────────────────
        if (!empty($usernameFromPath) && !in_array(strtolower($usernameFromPath), $reservedKeywords)) {
            $rawUsername  = strtolower(urldecode($usernameFromPath));
            $cleanUsername = str_replace(' ', '', $rawUsername);

            try {
                $pathUser = User::where(function ($query) use ($rawUsername, $cleanUsername) {
                        $query->where('username', $rawUsername)
                            ->orWhere('username', $cleanUsername);
                    })
                    ->where(function ($q) {
                        $q->where('preview_template', 1)->orWhere('status', 1)->orWhere('online_status', 1);
                    })
                    ->first();
                if ($pathUser) {
                    return $pathUser;
                }
            } catch (\Throwable $e) {}
        }

        // ── CASE 2: subdomain of supported base host(s) ───────────────────
        foreach ($subdomainBaseHosts as $websiteHost) {
            if (empty($websiteHost)
                || count(explode('.', $websiteHost)) < 2
                || $requestHost === $websiteHost
                || !str_ends_with($requestHost, '.' . $websiteHost)
            ) {
                continue;
            }

            $sub  = explode('.', $requestHost)[0];
            if (in_array(strtolower($sub), $reservedKeywords)) {
                continue;
            }

            try {
                $user = User::where(function ($q) use ($sub) {
                        $q->where('username', $sub)->orWhere('username', str_replace(' ', '', $sub));
                    })
                    ->where(function ($q) {
                        $q->where('preview_template', 1)->orWhere('status', 1)->orWhere('online_status', 1);
                    })
                    ->first();

                if ($user) {
                    return $user;
                }
            } catch (\Throwable $e) {}
        }

        // ── CASE 3: fully custom domain  ──────────────────────────────────
        $cleanCustomHost = preg_replace('/^https?:\/\//i', '', strtolower($requestHost));
        $cleanCustomHost = preg_replace('/^www\./i', '', $cleanCustomHost);

        try {
            $cDomain = \App\Models\User\UserCustomDomain::where(function ($q) use ($cleanCustomHost) {
                    $q->where('requested_domain', $cleanCustomHost)
                      ->orWhere('requested_domain', 'www.' . $cleanCustomHost)
                      ->orWhere('requested_domain', 'http://' . $cleanCustomHost)
                      ->orWhere('requested_domain', 'https://' . $cleanCustomHost)
                      ->orWhere('requested_domain', 'http://www.' . $cleanCustomHost)
                      ->orWhere('requested_domain', 'https://www.' . $cleanCustomHost);
                })
                ->where('status', 1)
                ->first();

            if ($cDomain) {
                $user = User::find($cDomain->user_id)
                    ?? User::where('preview_template', 1)->first()
                    ?? User::where('status', 1)->first()
                    ?? User::first();
                if ($user) {
                    return $user;
                }
            }

            // Dynamically resolve Agency Custom Domain if registered in SaaS Admin agencies table
            if (\Illuminate\Support\Facades\Schema::hasTable('agencies')) {
                $agency = \DB::table('agencies')->where(function($q) use ($cleanCustomHost) {
                    $q->where('custom_domain', $cleanCustomHost)
                      ->orWhere('custom_domain', 'www.' . $cleanCustomHost)
                      ->orWhere('custom_domain', 'https://' . $cleanCustomHost)
                      ->orWhere('custom_domain', 'http://' . $cleanCustomHost)
                      ->orWhere('custom_domain', 'LIKE', "%{$cleanCustomHost}%");
                })->first();

                if ($agency) {
                    $agencyUser = User::where('email', $agency->email)->first()
                        ?? User::where('agency_id', $agency->id)->first()
                        ?? User::where('status', 1)->first();
                    if ($agencyUser) {
                        return $agencyUser;
                    }
                }
            }

            // Dynamically resolve Agency Website Builder Custom Domain
            if (\Illuminate\Support\Facades\Schema::hasTable('wb_agency_settings')) {
                $rows = \DB::table('wb_agency_settings')
                    ->whereNotNull('custom_domain')
                    ->where('custom_domain', '!=', '')
                    ->get();
                foreach ($rows as $row) {
                    if (function_exists('wbHostsMatch') && wbHostsMatch($row->custom_domain ?? '', $cleanCustomHost)) {
                        if (!empty($row->customer_id) && \Illuminate\Support\Facades\Schema::hasTable('wb_customers')) {
                            $cust = \DB::table('wb_customers')->where('id', $row->customer_id)->first();
                            if ($cust) {
                                return (object)[
                                    'id'       => $cust->id,
                                    'username' => $cust->subdomain ?? 'agency',
                                    'email'    => $cust->email ?? '',
                                ];
                            }
                        }
                        return (object)[
                            'id'       => $row->id ?? 1,
                            'username' => $cleanCustomHost,
                            'email'    => $row->email ?? 'agency@websitebuilder.com',
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // ── CASE 4: Active Tenant Database or Custom Domain Fallback ─────────────────────────
        if (session('tenant_db')
            || (request() && request()->attributes->get('is_launchshop_custom_domain'))
            || (function_exists('isLaunchShopCustomDomain') && isLaunchShopCustomDomain($cleanCustomHost))
            || (\Illuminate\Support\Facades\DB::connection()->getDatabaseName() !== env('DB_DATABASE', env('CPANEL_USER', 'nooryak') . '_launchshop'))
        ) {
            // First try to resolve from the URL path — this handles the case where
            // the user just completed checkout and still has tenant_db in session.
            // Without this, preview_template=1 (grocery template) would be returned
            // instead of the newly-created user's store.
            if (!empty($usernameFromPath) && !in_array(strtolower($usernameFromPath), $reservedKeywords)) {
                $rawUsername   = strtolower(urldecode($usernameFromPath));
                $cleanUsername = str_replace(' ', '', $rawUsername);
                try {
                    $pathUser = User::where(function ($query) use ($rawUsername, $cleanUsername) {
                            $query->where('username', $rawUsername)
                                ->orWhere('username', $cleanUsername);
                        })
                        ->where(function ($q) {
                            $q->where('preview_template', 1)->orWhere('status', 1);
                        })
                        ->first();
                    if ($pathUser) {
                        return $pathUser;
                    }
                } catch (\Throwable $e) {}
            }

            try {
                $tenantUser = User::where('preview_template', 1)->first()
                    ?? User::where('status', 1)->first()
                    ?? User::first();
                if ($tenantUser) {
                    return $tenantUser;
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }


        return null;
    }
}

if (!function_exists('getUserNullCheck')) {

    function getUserNullCheck()
    {
        $user = getUser();
        if ($user && is_object($user) && isset($user->id)) {
            return $user;
        }

        try {
            $parsedUrl = parse_url(url()->current());
            $host = $parsedUrl['host'] ?? Request::getHost();
            $hostWithoutWww = str_replace('www.', '', $host);
            $hostWithWww    = 'www.' . $hostWithoutWww;

            return User::where('online_status', 1)
                ->where('status', 1)
                ->whereHas('user_custom_domains', function ($q) use ($hostWithWww, $hostWithoutWww) {
                    $q->where('status', 1)
                        ->where(function ($query) use ($hostWithWww, $hostWithoutWww) {
                            $query->where('requested_domain', $hostWithWww)
                                ->orWhere('requested_domain', $hostWithoutWww);
                        });
                })
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('cartTotal')) {
    function cartTotal()
    {
        $user = getUser();
        if (!$user) return 0;
        $username = $user->username;
        $total = 0;
        if (session()->has('cart_' . $username) && !empty(session()->get('cart_' . $username))) {
            $cart = session()->get('cart_' . $username);
            $user_id = $user->id;
            if (!is_null($cart) && is_array($cart)) {
                $validCart = [];
                foreach ($cart as $key => $cartItem) {
                    if (isset($cartItem['user_id']) && $cartItem['user_id'] == $user_id && isset($cartItem['id'])) {
                        $exists = DB::table('user_items')->where('id', $cartItem['id'])->where('user_id', $user_id)->exists();
                        if ($exists) {
                            $itemTotal = (float)($cartItem['total'] ?? 0);
                            if ($itemTotal <= 0 && isset($cartItem['product_price']) && isset($cartItem['qty'])) {
                                $itemTotal = (float)$cartItem['product_price'] * (int)$cartItem['qty'];
                            }
                            $total += $itemTotal;
                            $validCart[$key] = $cartItem;
                        }
                    }
                }
                if (count($validCart) !== count($cart)) {
                    if (empty($validCart)) {
                        session()->forget('cart_' . $username);
                    } else {
                        session()->put('cart_' . $username, $validCart);
                    }
                }
            }
        }

        return round($total, 2);
    }
}

if (!function_exists('flashAmountStatus')) {
    function flashAmountStatus($porduct_id, $current_price)
    {
        $now = Carbon::now()->format('Y-m-d H:i:s'); // Including seconds
        $product = DB::table('user_items')
            ->where([['user_items.flash', 1], ['id', $porduct_id]])
            ->where(function ($query) use ($now) {
                // 12-hour format handling
                $query->orWhere([
                    [DB::raw('CONCAT(user_items.start_date, " ", STR_TO_DATE(user_items.start_time, "%h:%i %p"))'), '<=', $now],
                    [DB::raw('CONCAT(user_items.end_date, " ", STR_TO_DATE(user_items.end_time, "%h:%i %p"))'), '>=', $now],
                ]);

                // 24-hour format handling
                $query->orWhere([
                    [DB::raw('CONCAT(user_items.start_date, " ", user_items.start_time)'), '<=', $now],
                    [DB::raw('CONCAT(user_items.end_date, " ", user_items.end_time)'), '>=', $now],
                ]);
            })->select('current_price', 'flash_amount')->first();

        if ($product) {
            $amount = $product->current_price - $product->current_price * ($product->flash_amount / 100);
            $data = [
                'amount' => $amount,
                'status' => true,
            ];
        } else {
            $amount = $current_price;
            $data = [
                'amount' => $amount,
                'status' => false,
            ];
        }
        return $data;
    }
}

if (!function_exists('cartSubTotal')) {
    function cartSubTotal()
    {
        $user = app()->bound('user') ? app('user') : (function_exists('getUser') ? getUser() : null);
        $username = ($user && is_object($user)) ? ($user->username ?? '') : '';
        $coupon = session()->has('user_coupon_' . $username) && !empty(session()->get('user_coupon_' . $username)) ? session()->get('user_coupon_' . $username) : 0;
        $cartTotal = cartTotal();
        $subTotal = $cartTotal - $coupon;

        return round($subTotal, 2);
    }
}

if (!function_exists('onlyDigitalItemsInCart')) {
    function onlyDigitalItemsInCart()
    {
        $userObj  = app()->bound('user') ? app('user') : null;
        $username = ($userObj && is_object($userObj) && !empty($userObj->username) && $userObj->username !== 'guest') ? $userObj->username : '';
        if (empty($username)) {
            $u = getUser();
            $username = ($u && is_object($u) && !empty($u->username)) ? $u->username : '';
        }
        if (empty($username)) {
            return false;
        }
        $cart = session()->get('cart_' . $username, []);
        if (!empty($cart)) {
            foreach ($cart as $key => $cartItem) {
                if (isset($cartItem["id"])) {
                    $item = UserItem::find($cartItem["id"]);
                    if ($item && $item->type == 'digital') {
                        return true;
                    }
                }
            }
        }
        return false;
    }
}



if (!function_exists('onlyDigitalItems')) {
    function onlyDigitalItems($order)
    {

        $oitems = $order->orderitems;
        foreach ($oitems as $key => $oitem) {

            if ($oitem->item->type != 'digital') {
                return false;
            }
        }

        return true;
    }
}
if (!function_exists('tax')) {
    function tax()
    {
        if (Session::has('myfatoorah_user')) {
            $user = Session::get('myfatoorah_user');
        } else {
            $user = getUser();
        }
        
        $permissions = \App\Http\Helpers\UserPermissionHelper::packagePermission($user->id);
        $permissions = json_decode($permissions, true);
        if (!is_array($permissions) || !in_array('GST Billing', $permissions)) {
            return 0.00;
        }

        $bex = UserShopSetting::where('user_id', $user->id)->first();
        $tax = $bex ? $bex->tax : 0.00;
        if (session()->has('cart_' . $user->username) && !empty(session()->get('cart_' . $user->username))) {
            $tax = (cartSubTotal() * $tax) / 100;
        }

        return round($tax, 2);
    }
}
if (!function_exists('tax_percentage')) {
    function tax_percentage()
    {
        if (Session::has('myfatoorah_user')) {
            $user = Session::get('myfatoorah_user');
        } else {
            $user = getUser();
        }
        
        $permissions = \App\Http\Helpers\UserPermissionHelper::packagePermission($user->id);
        $permissions = json_decode($permissions, true);
        if (!is_array($permissions) || !in_array('GST Billing', $permissions)) {
            return 0.00;
        }

        $bex = UserShopSetting::where('user_id', $user->id)->first();
        return $bex ? $bex->tax : 0.00;
    }
}


if (!function_exists('coupon')) {
    function coupon()
    {
        return session()->has('coupon') && !empty(session()->get('coupon')) ? round(session()->get('coupon'), 2) : 0.00;
    }
}


if (!function_exists('getCdomain')) {
    function getCdomain($user)
    {
        try {
            if ($user && is_object($user) && isset($user->id)) {
                $cdomain = \App\Models\User\UserCustomDomain::where('user_id', $user->id)
                    ->where('status', 1)
                    ->first();
                if ($cdomain && !empty($cdomain->requested_domain)) {
                    return $cdomain->requested_domain;
                }
            }
        } catch (\Throwable $e) {}
        return false;
    }
}

if (!function_exists('detailsUrl')) {

    function detailsUrl($user)
    {
        $username = is_object($user) ? strtolower(trim((string) $user->username)) : strtolower(trim((string) $user));
        $username = str_replace(' ', '', $username);

        if (is_object($user) && method_exists($user, 'custom_domains')) {
            // Skip custom domain check for templates so they always preview on the platform subdomain
            if (empty($user->preview_template)) {
                $customDomain = getCdomain($user);
                if ($customDomain !== false) {
                    return '//' . ltrim($customDomain, '/');
                }
            }
        }

        $scheme = (request()->isSecure() || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https'))
            ? 'https'
            : (request()->getScheme() ?: 'https');

        $httpHost = strtolower(trim((string) (request()->getHttpHost() ?: ($_SERVER['HTTP_HOST'] ?? env('WEBSITE_HOST', 'launchshop.in')))));
        $reqHost = preg_replace('/:\d+$/', '', $httpHost);
        $cleanHost = preg_replace('/^(launchshop|checkout|www|app|websitebuilder|website-builder|whatsappbulk|whatsapp-bulk|whatsapp|wa|ecombuilder|ecom-builder)\./i', '', $reqHost);

        $envHost = preg_replace('/:\d+$/', '', strtolower(trim((string) env('WEBSITE_HOST', ''))));
        $appHost = preg_replace('/:\d+$/', '', strtolower((string) parse_url(env('APP_URL', ''), PHP_URL_HOST)));
        $baseCandidates = array_values(array_unique(array_filter([
            $envHost,
            $appHost,
            'launchshop.in',
            'launchshop.top',
            'saasreselling.com',
            'saasreselling.in',
        ], function ($h) {
            return !empty($h) && !in_array($h, ['localhost', '127.0.0.1'], true);
        })));

        $baseHost = '';
        foreach ($baseCandidates as $candidate) {
            if ($cleanHost === $candidate || $reqHost === $candidate || str_ends_with($reqHost, '.' . $candidate)) {
                $baseHost = $candidate;
                break;
            }
        }

        if (empty($baseHost) && !empty($cleanHost) && !in_array($cleanHost, ['localhost', '127.0.0.1'], true) && !filter_var($cleanHost, FILTER_VALIDATE_IP) && str_contains($cleanHost, '.')) {
            $baseHost = $cleanHost;
        }

        $reservedSubdomains = ['launchshop', 'checkout', 'www', 'app', 'admin', 'websitebuilder', 'website-builder', 'whatsappbulk', 'whatsapp', 'ecombuilder', 'ecom-builder'];

        // Temporary toggle: open template previews via path (https://domain.com/username) until wildcard SSL is renewed.
        // Set TEMPLATE_PREVIEW_USE_SUBDOMAIN=true in .env to re-enable subdomain previews.
        $useSubdomainForTemplates = filter_var(env('TEMPLATE_PREVIEW_USE_SUBDOMAIN', false), FILTER_VALIDATE_BOOLEAN);
        $isTemplatePreview = is_object($user) && !empty($user->preview_template);

        if ((!$isTemplatePreview || $useSubdomainForTemplates) && !empty($baseHost) && !empty($username) && !in_array($username, $reservedSubdomains, true)) {
            $port = '';
            if (str_contains($httpHost, ':')) {
                $parts = explode(':', $httpHost, 2);
                if (!empty($parts[1]) && !in_array($parts[1], ['80', '443'], true)) {
                    $port = ':' . $parts[1];
                }
            }
            return $scheme . '://' . $username . '.' . $baseHost . $port;
        }

        if (!empty($httpHost) && !in_array($reqHost, ['localhost', '127.0.0.1'], true)) {
            return $scheme . '://' . $httpHost . '/' . $username;
        }

        return url('/' . $username);
    }
}

if (!function_exists('ProductCountByCategory')) {

    function ProductCountByCategory($language_id, $category_id)
    {
        return UserItemContent::where([['language_id', $language_id], ['category_id', $category_id]])->count();
    }
}
if (!function_exists('hexToRgba')) {

    function hexToRgba($hex, $alpha = .5)
    {
        // Remove the hash at the start if it's there
        $hex = ltrim($hex, '#');

        // Parse the hex color
        if (strlen($hex) == 6) {
            list($r, $g, $b) = sscanf($hex, "%02x%02x%02x");
        } elseif (strlen($hex) == 3) {
            list($r, $g, $b) = sscanf($hex, "%1x%1x%1x");
            $r = $r * 17;
            $g = $g * 17;
            $b = $b * 17;
        } else {
            return '10, 71, 46';
        }

        // Ensure alpha is between 0 and 1
        $alpha = min(max($alpha, 0), 1);

        // Return the rgba color code
        return "$r, $g, $b";
    }
}

if (!function_exists('paytabInfo')) {
    function paytabInfo($type, $user_id = null)
    {
        if ($type == 'user') {
            $paytabs = UserPaymentGeteway::where([['user_id', $user_id], ['keyword', 'paytabs']])->first();
        } else {
            $paytabs = PaymentGateway::where('keyword', 'paytabs')->first();
        }
        $paytabsInfo = json_decode($paytabs->information, true);
        if ($paytabsInfo['country'] == 'global') {
            $currency = 'USD';
        } elseif ($paytabsInfo['country'] == 'sa') {
            $currency = 'SAR';
        } elseif ($paytabsInfo['country'] == 'uae') {
            $currency = 'AED';
        } elseif ($paytabsInfo['country'] == 'egypt') {
            $currency = 'EGP';
        } elseif ($paytabsInfo['country'] == 'oman') {
            $currency = 'OMR';
        } elseif ($paytabsInfo['country'] == 'jordan') {
            $currency = 'JOD';
        } elseif ($paytabsInfo['country'] == 'iraq') {
            $currency = 'IQD';
        } else {
            $currency = 'USD';
        }
        return [
            'server_key' => $paytabsInfo['server_key'],
            'profile_id' => $paytabsInfo['profile_id'],
            'url'        => $paytabsInfo['api_endpoint'],
            'currency'   => $currency,
        ];
    }


if (!function_exists('resolveProductVariationLabel')) {
    /**
     * Resolve a product variation group's display title, ignoring orphaned numeric FK IDs.
     */
    function resolveProductVariationLabel($product_variation, $uLang = null)
    {
        if (!$product_variation) {
            return '';
        }

        $pvcs = \App\Models\User\ProductVariationContent::where('product_variation_id', $product_variation->id)
            ->orderBy('id')
            ->get();

        if ($pvcs->isEmpty()) {
            return '';
        }

        if (!empty($uLang)) {
            $pvcs = $pvcs->sortByDesc(function ($row) use ($uLang) {
                return (int) $row->language_id === (int) $uLang ? 1 : 0;
            })->values();
        }

        foreach ($pvcs as $pvc) {
            if (empty($pvc->variation_name)) {
                continue;
            }

            $raw = trim((string) $pvc->variation_name);
            if ($raw === '') {
                continue;
            }

            if (!is_numeric($raw)) {
                return $raw;
            }

            $ownerUserId = !empty($product_variation->user_id)
                ? (int) $product_variation->user_id
                : (!empty($pvc->user_id) ? (int) $pvc->user_id : null);

            $vc = \App\Models\VariantContent::where('id', (int) $raw)
                ->when($ownerUserId, function ($q) use ($ownerUserId) {
                    return $q->where(function ($uq) use ($ownerUserId) {
                        $uq->where('user_id', $ownerUserId)->orWhereNull('user_id');
                    });
                })
                ->first();

            // Support legacy/imported rows that stored variants.id (variant_id) instead of variant_contents.id
            if (!$vc) {
                $vcQuery = \App\Models\VariantContent::where('variant_id', (int) $raw)
                    ->when($ownerUserId, function ($q) use ($ownerUserId) {
                        return $q->where(function ($uq) use ($ownerUserId) {
                            $uq->where('user_id', $ownerUserId)->orWhereNull('user_id');
                        });
                    });
                if (!empty($uLang)) {
                    $vc = (clone $vcQuery)->where('language_id', (int) $uLang)->first() ?? $vcQuery->first();
                } else {
                    $vc = $vcQuery->first();
                }
            }

            if (!$vc) {
                continue;
            }

            if (!empty($uLang) && (int) $vc->language_id !== (int) $uLang) {
                $translated = \App\Models\VariantContent::where('variant_id', $vc->variant_id)
                    ->where('language_id', $uLang)
                    ->when($ownerUserId, function ($q) use ($ownerUserId) {
                        return $q->where(function ($uq) use ($ownerUserId) {
                            $uq->where('user_id', $ownerUserId)->orWhereNull('user_id');
                        });
                    })
                    ->first();
                if ($translated && trim((string) $translated->name) !== '') {
                    $vc = $translated;
                }
            }

            $resolved = trim((string) $vc->name);
            if ($resolved !== '') {
                return $resolved;
            }
        }

        return '';
    }
}

if (!function_exists('resolveProductVariantOptionData')) {
    /**
     * Resolve a product variant option label and optional hex color, skipping orphaned numeric IDs.
     */
    function resolveProductVariantOptionData($variant_content_option, $uLang = null, $ownerUserId = null, $isColor = false)
    {
        if (!$variant_content_option) {
            return null;
        }

        $pvocs = \App\Models\User\ProductVariantOptionContent::where('product_variant_option_id', $variant_content_option->id)
            ->orderBy('id')
            ->get();

        if ($pvocs->isEmpty()) {
            return null;
        }

        if (!empty($uLang)) {
            $pvocs = $pvocs->sortByDesc(function ($row) use ($uLang) {
                return (int) $row->language_id === (int) $uLang ? 1 : 0;
            })->values();
        }

        $effectiveOwnerId = $ownerUserId ?? (!empty($variant_content_option->user_id) ? (int) $variant_content_option->user_id : null);
        $optName = '';
        $colorHex = null;

        foreach ($pvocs as $pvoc) {
            if (empty($pvoc->option_name)) {
                continue;
            }

            $raw = trim((string) $pvoc->option_name);
            if ($raw === '') {
                continue;
            }

            $rowOwnerId = $effectiveOwnerId ?? (!empty($pvoc->user_id) ? (int) $pvoc->user_id : null);

            if (!is_numeric($raw)) {
                $optName = $raw;
                break;
            }

            $voc = \App\Models\VariantOptionContent::where('id', (int) $raw)
                ->when($rowOwnerId, function ($q) use ($rowOwnerId) {
                    return $q->where(function ($uq) use ($rowOwnerId) {
                        $uq->where('user_id', $rowOwnerId)->orWhereNull('user_id');
                    });
                })
                ->first();

            // Support legacy/imported rows that stored variant_options.id (variant_option_id) instead of variant_option_contents.id
            if (!$voc) {
                $vocQuery = \App\Models\VariantOptionContent::where('variant_option_id', (int) $raw)
                    ->when($rowOwnerId, function ($q) use ($rowOwnerId) {
                        return $q->where(function ($uq) use ($rowOwnerId) {
                            $uq->where('user_id', $rowOwnerId)->orWhereNull('user_id');
                        });
                    });
                if (!empty($uLang)) {
                    $voc = (clone $vocQuery)->where('language_id', (int) $uLang)->first() ?? $vocQuery->first();
                } else {
                    $voc = $vocQuery->first();
                }
            }

            if (!$voc) {
                continue;
            }

            if (!empty($uLang) && (int) $voc->language_id !== (int) $uLang) {
                $translated = \App\Models\VariantOptionContent::where('variant_id', $voc->variant_id)
                    ->where('index_key', $voc->index_key)
                    ->where('language_id', $uLang)
                    ->when($rowOwnerId, function ($q) use ($rowOwnerId) {
                        return $q->where(function ($uq) use ($rowOwnerId) {
                            $uq->where('user_id', $rowOwnerId)->orWhereNull('user_id');
                        });
                    })
                    ->first();
                if ($translated && trim((string) $translated->option_name) !== '') {
                    $voc = $translated;
                }
            }

            $candidate = trim((string) $voc->option_name);
            if ($candidate !== '') {
                $optName = $candidate;
                if (!empty($voc->color_code)) {
                    $colorHex = $voc->color_code;
                }
                break;
            }
        }

        if ($optName === '') {
            return null;
        }

        if (empty($colorHex) && function_exists('getColorHex')) {
            $colorHex = ($isColor || !empty(getColorHex($optName))) ? getColorHex($optName) : null;
        }

        return [
            'option' => $variant_content_option,
            'label' => $optName,
            'color_hex' => $colorHex,
        ];
    }
}

if (!function_exists('getProductVariantGroups')) {
    /**
     * Return deduplicated, valid variation groups and resolved options for an item.
     */
    function getProductVariantGroups($item_id, $uLang = null)
    {
        if (empty($item_id)) {
            return [];
        }

        if ($uLang === null && function_exists('app') && app()->bound('userCurrentLang')) {
            $boundLang = app('userCurrentLang');
            if ($boundLang && !empty($boundLang->id)) {
                $uLang = $boundLang->id;
            }
        }

        $product_variations = \App\Models\User\ProductVariation::where('item_id', $item_id)->get();
        if ($product_variations->isEmpty()) {
            return [];
        }

        $groups = [];
        foreach ($product_variations as $pv) {
            $variantLabel = resolveProductVariationLabel($pv, $uLang);
            if ($variantLabel === '') {
                continue;
            }

            $options = \App\Models\User\ProductVariantOption::where('product_variation_id', $pv->id)->get();
            if ($options->isEmpty()) {
                continue;
            }

            $ownerUserId = !empty($pv->user_id) ? (int) $pv->user_id : null;
            $lowerLabel = strtolower($variantLabel);
            $isColor = in_array($lowerLabel, ['color', 'colors', 'colour', 'colours'], true)
                || str_contains($lowerLabel, 'color')
                || str_contains($lowerLabel, 'colour');

            $resolvedOptions = [];
            foreach ($options as $option) {
                $optData = resolveProductVariantOptionData($option, $uLang, $ownerUserId, $isColor);
                if ($optData !== null) {
                    $resolvedOptions[] = $optData;
                }
            }

            if (empty($resolvedOptions)) {
                continue;
            }

            $dedupKey = strtolower($variantLabel);
            if (isset($groups[$dedupKey])) {
                $existingOptLabels = array_map(function ($item) {
                    return strtolower(trim((string) $item['label']));
                }, $groups[$dedupKey]['options']);
                foreach ($resolvedOptions as $optData) {
                    $optKey = strtolower(trim((string) $optData['label']));
                    if (!in_array($optKey, $existingOptLabels, true)) {
                        $groups[$dedupKey]['options'][] = $optData;
                        $existingOptLabels[] = $optKey;
                    }
                }
                continue;
            }

            $groups[$dedupKey] = [
                'variation' => $pv,
                'label' => $variantLabel,
                'is_color' => $isColor,
                'options' => $resolvedOptions,
            ];
        }

        return array_values($groups);
    }
}

    function check_variation($item_id)
    {
        return count(getProductVariantGroups($item_id));
    }
}

if (!function_exists('detectTextDirection')) {
    function detectTextDirection($text)
    {
        $length = mb_strlen($text, 'UTF-8');
        $rtlCount = 0;
        $ltrCount = 0;

        for ($i = 0; $i < $length; $i++) {
            $char = mb_substr($text, $i, 1, 'UTF-8');
            $direction = IntlChar::charDirection($char);

            if (
                $direction == IntlChar::CHAR_DIRECTION_RIGHT_TO_LEFT
                || $direction == IntlChar::CHAR_DIRECTION_RIGHT_TO_LEFT_ARABIC
                || $direction == IntlChar::CHAR_DIRECTION_RIGHT_TO_LEFT_EMBEDDING
                || $direction == IntlChar::CHAR_DIRECTION_RIGHT_TO_LEFT_OVERRIDE
            ) {
                $rtlCount++;
            } else {
                $ltrCount++;
            }
        }

        if ($rtlCount > $ltrCount) {
            return 'rtl'; // Right-to-left
        } elseif ($ltrCount > $rtlCount) {
            return 'ltr'; // Left-to-right
        } else {
            return 'rtl'; // If both counts are equal, or if text is empty
        }
    }
}

if (!function_exists('flasSaleActive')) {
    function flasSaleActive($end_date, $end_time)
    {
        $date = Carbon::parse($end_date . ' ' . $end_time);
        if ($date->isPast()) {
            return 'deactive';
        } else {
            return 'active';
        }
    }
}
if (!function_exists('VariationStock')) {
    function VariationStock($item_id)
    {
        $groups = getProductVariantGroups($item_id);
        $varitaion_stock = [
            'has_variation' => 'no',
            'stock' => 'no'
        ];
        if (!empty($groups)) {
            $varitaion_stock['has_variation'] = 'yes';
            $has_stock = false;
            foreach ($groups as $group) {
                foreach ($group['options'] as $optItem) {
                    if ($optItem['option']->stock > 0) {
                        $has_stock = true;
                        break 2;
                    }
                }
            }
            $varitaion_stock['stock'] = $has_stock ? 'yes' : 'no';
        }
        return $varitaion_stock;
    }
}

if (!function_exists('checkWishList')) {
    function checkWishList($item_id, $customer_id)
    {
        $check = CustomerWishList::where([['customer_id', $customer_id], ['item_id', $item_id]])->first();
        if ($check) {
            return true;
        } else {
            return false;
        }
    }
}


if (!function_exists('canonicalUrl')) {
    function canonicalUrl()
    {
        $user = getUser();

        // Safely bail if user is null (e.g. on 404 pages, websitebuilder/checkout subdomains)
        if (!$user) {
            return request()->url();
        }

        if (!empty($user->subdomain_status) && $user->subdomain_status == 1) {
            $domain = getParam() . '.' . env('WEBSITE_HOST');
        } else {
            $domain = env('WEBSITE_HOST');
        }

        // check if the user has a custom domain
        $customDomain = null;
        try { $customDomain = getCdomain($user); } catch (\Throwable $e) {}
        if ($customDomain !== false && !empty($customDomain)) {
            $domain = $customDomain;
        }

        if (!preg_match('/^https?:\/\//', $domain)) {
            // current request's scheme (http or https) to the domain
            $scheme = request()->getScheme() . '://';
            $domain = $scheme . ltrim($domain, '/');
        }

        //current path and decode URL-encoded characters
        $path = urldecode(request()->path());

        if ((!empty($user->subdomain_status) && $user->subdomain_status == 1) || (!empty($customDomain) && $customDomain !== false)) {
            $subdomain = getParam();
            $pathSegments = explode('/', $path);
            if ($pathSegments[0] === $subdomain) {
                array_shift($pathSegments);
                $path = implode('/', $pathSegments);
            }
        }

        $path = str_replace(['–', ',', ' '], '-', $path);
        $path = preg_replace('/-+/', '-', $path);
        $path = strtolower($path);

        $canonicalUrl = rtrim($domain, '/') . '/' . ltrim($path, '/');
        return $canonicalUrl;
    }
}

if (!function_exists('hasStaffPerm')) {
    function hasStaffPerm($permissionKey) {
        if (!Session::has('staff_id')) {
            return true;
        }
        $perms = Session::get('staff_permissions', []);
        if (!is_array($perms)) return false;

        // Master / Parent permission overrides
        if (in_array('Shop Management', $perms)) return true;

        $itemsKeys = ['Products / Items', 'Items', 'Products Management', 'Product Management'];
        $productKeys = array_merge(['Products', 'Categories', 'Subcategories', 'Product Labels', 'Product Variants'], $itemsKeys);

        if ($permissionKey == 'Shop Management') {
            $shopKeys = array_merge($productKeys, ['Orders', 'Sales Report']);
            foreach ($shopKeys as $key) {
                if (in_array($key, $perms)) return true;
            }
        }

        if ($permissionKey == 'Products') {
            foreach ($productKeys as $key) {
                if (in_array($key, $perms)) return true;
            }
        }

        if (in_array('Products', $perms) && in_array($permissionKey, array_merge(['Categories', 'Subcategories', 'Product Labels', 'Product Variants'], $itemsKeys))) {
            return true;
        }

        if (in_array($permissionKey, $itemsKeys) || $permissionKey == 'Products / Items' || $permissionKey == 'Items') {
            foreach ($itemsKeys as $ik) {
                if (in_array($ik, $perms)) return true;
            }
        }

        return in_array($permissionKey, $perms);
    }
}

if (!function_exists('themeView')) {
    function themeView($view, array $data = [])
    {
        return app('theme.service')->view($view, $data);
    }
}

if (!function_exists('themeAsset')) {
    function themeAsset($path)
    {
        $theme = app('theme.service')->getActiveTheme();
        if ($theme === 'vegetables') {
            $theme = 'grocery';
        }
        return asset("assets/user-front/themes/{$theme}/" . ltrim($path, '/'));
    }
}


/**
 * Check if the application is currently using the agency database
 *
 * @return bool
 */
if (!function_exists('isUsingAgencyDb')) {
    function isUsingAgencyDb(): bool
    {
        return session('using_agency_db', false) === true;
    }
}

/**
 * Get current custom domain information if active
 *
 * @return array|null
 */
if (!function_exists('getCustomDomainInfo')) {
    function getCustomDomainInfo(): ?array
    {
        if (!session('custom_domain_active', false)) {
            return null;
        }

        return [
            'user_id' => session('custom_domain_user_id'),
            'domain' => session('custom_domain_name'),
            'using_agency_db' => session('using_agency_db', false),
        ];
    }
}

/**
 * Get the current database name
 *
 * @return string
 */
if (!function_exists('getCurrentDatabaseName')) {
    function getCurrentDatabaseName(): string
    {
        return config('database.connections.mysql.database', 'maindb');
    }
}

/**
 * Reliable check: is this request/session a Website Builder checkout?
 *
 * Priority order:
 *  1. Explicit product_type flag  → "website_builder" = true, "launchshop" = false (no ambiguity)
 *  2. is_website_builder = 1      → true (kept for backward compat)
 *  3. Session wb_checkout_req     → check product_type stored when WB checkout began
 *  4. Host-based detection        → websitebuilder.* subdomain = true
 */
if (!function_exists('isWebsiteBuilderCheckout')) {
    function isWebsiteBuilderCheckout($request = null): bool
    {
        $req = $request ?: request();

        // ── 1. Explicit product_type flag (most reliable) ──────────────────
        $productType = is_array($req)
            ? ($req['product_type'] ?? null)
            : (method_exists($req, 'input') ? $req->input('product_type') : ($req->product_type ?? null));

        if (!empty($productType)) {
            return strtolower(trim($productType)) === 'website_builder';
        }

        // ── 2. Legacy is_website_builder flag ──────────────────────────────
        $flag = is_array($req)
            ? ($req['is_website_builder'] ?? null)
            : (method_exists($req, 'input') ? $req->input('is_website_builder') : ($req->is_website_builder ?? null));

        if ($flag === true || $flag === 1 || $flag === '1' || $flag === 'true') {
            return true;
        }

        // ── 3. Session: check wb_checkout_req first (set by WB processCheckout) ─
        $wbSess = session('wb_checkout_req');
        if (is_array($wbSess)) {
            $wbProdType = strtolower(trim($wbSess['product_type'] ?? ''));
            if ($wbProdType === 'website_builder') return true;
            if ($wbProdType === 'launchshop')      return false;
            // Legacy flag inside wb_checkout_req
            $wbFlag = $wbSess['is_website_builder'] ?? null;
            if ($wbFlag === true || $wbFlag === 1 || $wbFlag === '1') return true;
        }

        // ── 4. Host-based detection (subdomain = websitebuilder.*) ─────────
        $refererHost = strtolower(parse_url(request()->headers->get('referer') ?? '', PHP_URL_HOST) ?? '');
        $currentHost = strtolower(request()->getHost() ?? '');
        if (
            str_starts_with($refererHost, 'websitebuilder.') ||
            str_starts_with($refererHost, 'website-builder.') ||
            str_starts_with($currentHost, 'websitebuilder.')  ||
            str_starts_with($currentHost, 'website-builder.')
        ) {
            return true;
        }

        return false;
    }
}

if (!function_exists('user_item_image_url')) {
    /**
     * Resolve a product thumbnail/slider filename to a public URL.
     * Checks slider-images and thumbnail folders so gallery images load
     * even when records point at the other directory.
     */
    function user_item_image_url($image, $prefer = 'auto')
    {
        $placeholder = asset('assets/front/images/placeholder.png');
        if (empty($image) || $image === 'noimage.jpg') {
            return $placeholder;
        }

        $image = trim((string) $image);

        if (str_starts_with($image, '//')) {
            return 'https:' . $image;
        }
        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
            return $image;
        }
        if (str_starts_with($image, '/storage/') || str_starts_with($image, 'storage/')) {
            $rel = ltrim($image, '/');
            return file_exists(public_path($rel)) ? asset($rel) : $placeholder;
        }
        if (str_starts_with($image, 'assets/')) {
            return file_exists(public_path($image)) ? asset($image) : $placeholder;
        }

        $image = ltrim($image, '/');
        $base = basename($image);
        $candidates = [];

        if ($prefer === 'slider') {
            $candidates[] = 'assets/front/img/user/items/slider-images/' . $base;
            $candidates[] = 'assets/front/img/user/items/' . $image;
            $candidates[] = 'assets/front/img/user/items/thumbnail/' . $base;
        } elseif ($prefer === 'thumbnail') {
            $candidates[] = 'assets/front/img/user/items/thumbnail/' . $base;
            $candidates[] = 'assets/front/img/user/items/slider-images/' . $base;
            $candidates[] = 'assets/front/img/user/items/' . $image;
        } elseif (str_starts_with($image, 'thumbnail/')) {
            $candidates[] = 'assets/front/img/user/items/' . $image;
            $candidates[] = 'assets/front/img/user/items/thumbnail/' . $base;
            $candidates[] = 'assets/front/img/user/items/slider-images/' . $base;
        } elseif (str_starts_with($image, 'slider-images/')) {
            $candidates[] = 'assets/front/img/user/items/' . $image;
            $candidates[] = 'assets/front/img/user/items/slider-images/' . $base;
            $candidates[] = 'assets/front/img/user/items/thumbnail/' . $base;
        } else {
            $candidates[] = 'assets/front/img/user/items/slider-images/' . $base;
            $candidates[] = 'assets/front/img/user/items/thumbnail/' . $base;
        }

        foreach ($candidates as $rel) {
            if (file_exists(public_path($rel))) {
                return asset($rel);
            }
        }

        return !empty($candidates) ? asset($candidates[0]) : $placeholder;
    }
}

if (!function_exists('templatePreviewUrl')) {
    /**
     * Resolves template preview image URL preferring modern .webp format,
     * falling back to .png / original file / placeholder.
     *
     * @param string|null $filename
     * @return string
     */
    function templatePreviewUrl(?string $filename): string
    {
        $dir = 'assets/front/img/template-previews/';
        $placeholder = function_exists('asset') ? asset('assets/front/images/placeholder.png') : '/assets/front/images/placeholder.png';

        if (empty($filename)) {
            return $placeholder;
        }

        $clean = basename(trim($filename));
        $nameWithoutExt = pathinfo($clean, PATHINFO_FILENAME);

        // Preference order:
        // 1. .webp file
        // 2. Exact requested file
        // 3. .png file
        // 4. .jpg / .jpeg file
        $candidates = [
            $nameWithoutExt . '.webp',
            $clean,
            $nameWithoutExt . '.png',
            $nameWithoutExt . '.jpg',
            $nameWithoutExt . '.jpeg',
        ];

        foreach (array_unique($candidates) as $candidate) {
            $rel = $dir . $candidate;
            $fullPath = function_exists('public_path') ? public_path($rel) : (__DIR__ . '/../../../public/' . $rel);
            if (file_exists($fullPath)) {
                return function_exists('asset') ? asset($rel) : ('/' . $rel);
            }
        }

        // Fallback: prefer .webp path
        $preferred = preg_replace('/\.(png|jpe?g)$/i', '.webp', $clean);
        return function_exists('asset') ? asset($dir . $preferred) : ('/' . $dir . $preferred);
    }
}

if (!function_exists('templatePreviewFilename')) {
    /**
     * Resolves the best existing filename for a template preview.
     *
     * @param string|null $filename
     * @return string
     */
    function templatePreviewFilename(?string $filename): string
    {
        if (empty($filename)) {
            return '';
        }

        $dir = 'assets/front/img/template-previews/';
        $clean = basename(trim($filename));
        $nameWithoutExt = pathinfo($clean, PATHINFO_FILENAME);

        $candidates = [
            $nameWithoutExt . '.webp',
            $clean,
            $nameWithoutExt . '.png',
        ];

        foreach (array_unique($candidates) as $candidate) {
            $fullPath = function_exists('public_path') ? public_path($dir . $candidate) : (__DIR__ . '/../../../public/' . $dir . $candidate);
            if (file_exists($fullPath)) {
                return $candidate;
            }
        }

        return preg_replace('/\.(png|jpe?g)$/i', '.webp', $clean);
    }
}

if (!function_exists('getColorHex')) {
    /**
     * Resolves a CSS hex/rgb color from an option name or string.
     *
     * @param string|null $name
     * @return string|null
     */
    function getColorHex(?string $name): ?string
    {
        if (empty($name)) {
            return null;
        }

        $clean = strtolower(trim($name));

        // Hex code check anywhere in string (e.g. #fff, #ffffff, #000000, "Red (#ef4444)")
        if (preg_match('/#([a-f0-9]{6}|[a-f0-9]{3})\b/i', $clean, $matches)) {
            return strtolower($matches[0]);
        }

        $clean = str_replace(['-', '_'], ' ', $clean);

        $colors = [
            'black' => '#000000',
            'white' => '#ffffff',
            'red' => '#ef4444',
            'blue' => '#2563eb',
            'green' => '#16a34a',
            'yellow' => '#eab308',
            'orange' => '#ea580c',
            'purple' => '#9333ea',
            'pink' => '#ec4899',
            'brown' => '#451a03',
            'dark brown' => '#361b0d',
            'coffee' => '#4a2c11',
            'chocolate' => '#3d1c02',
            'gray' => '#6b7280',
            'grey' => '#6b7280',
            'light gray' => '#d1d5db',
            'light grey' => '#d1d5db',
            'dark gray' => '#374151',
            'dark grey' => '#374151',
            'navy' => '#1e3a8a',
            'navy blue' => '#1e3a8a',
            'sky blue' => '#38bdf8',
            'royal blue' => '#1d4ed8',
            'light blue' => '#93c5fd',
            'dark blue' => '#1e3a8a',
            'teal' => '#0d9488',
            'cyan' => '#06b6d4',
            'maroon' => '#800000',
            'olive' => '#65a30d',
            'lime' => '#84cc16',
            'aqua' => '#06b6d4',
            'silver' => '#c0c0c0',
            'gold' => '#ffd700',
            'golden' => '#ffd700',
            'beige' => '#f5f5dc',
            'ivory' => '#fffff0',
            'coral' => '#f87171',
            'khaki' => '#f0e68c',
            'indigo' => '#4f46e5',
            'violet' => '#7c3aed',
            'magenta' => '#c026d3',
            'turquoise' => '#14b8a6',
            'burgundy' => '#800020',
            'wine' => '#722f37',
            'cream' => '#fdfbf7',
            'tan' => '#d2b48c',
            'mustard' => '#e1ad01',
            'charcoal' => '#36454f',
            'peach' => '#fed7aa',
            'rust' => '#b45309',
            'mint' => '#86efac',
            'lavender' => '#e9d5ff',
            'rose' => '#f43f5e',
            'camel' => '#c19a6b',
            'salmon' => '#fb7185',
            'plum' => '#86198f',
            'amber' => '#d97706',
            'emerald' => '#059669',
            'fuchsia' => '#d946ef',
            'copper' => '#b87333',
            'bronze' => '#cd7f32',
            'denim' => '#1560bd',
        ];

        return $colors[$clean] ?? null;
    }
}

if (!function_exists('format_color')) {
    function format_color($color)
    {
        if (empty($color)) {
            return '';
        }
        $c = trim((string)$color);
        if ($c === '' || $c === 'transparent' || $c === 'inherit') {
            return $c;
        }
        if (str_starts_with($c, '#') || str_starts_with($c, 'rgb') || str_starts_with($c, 'hsl') || str_starts_with($c, 'var')) {
            return $c;
        }
        if (preg_match('/^[a-fA-F0-9]{3,8}$/', $c)) {
            return '#' . $c;
        }
        return $c;
    }
}




