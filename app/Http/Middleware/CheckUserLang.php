<?php

namespace App\Http\Middleware;

use App\Models\Language;
use App\Models\User\Language as UserLanguage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;


class CheckUserLang
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::guard('web')->user() ?? getUser();
        if (empty($user) || !is_object($user) || !isset($user->id)) {
            return $next($request);
        }
        $username = $user->username;
        $userId = $user->id;

        $fallbackLang = UserLanguage::where('user_id', $userId)->where('is_default', 1)->first()
            ?? UserLanguage::where('user_id', $userId)->where('code', 'en')->first()
            ?? UserLanguage::where('user_id', $userId)->first();

        // Normalize any legacy/bookmarked ?language=ar query param to non-Arabic default
        if ($request->has('language')) {
            $reqLangCode = $request->query('language');
            $validReqLang = (!empty($reqLangCode) && $reqLangCode !== 'ar')
                ? UserLanguage::where('user_id', $userId)->where('code', $reqLangCode)->exists()
                : false;
            if (!$validReqLang && $fallbackLang) {
                $request->merge(['language' => $fallbackLang->code]);
            }
        }

        $cookieName = 'userDashboardLang_' . $userId;

        if (session()->get('user_lang_' . $username) === 'ar' && $fallbackLang) {
            session()->put('user_lang_' . $username, $fallbackLang->code);
        }
        if (session()->get('userDashboardLang') === 'ar' && $fallbackLang) {
            session()->put('userDashboardLang', $fallbackLang->code);
        }

        if (session()->has('user_lang_' . $username)) {

            if (!is_null(getUserNullCheck())) {

                // Website language
                app()->setLocale(session()->get('user_lang_' . $username));
            } else {

                // Dashboard language
                if (Cookie::has($cookieName)) {

                    $cookieLangCode = Cookie::get($cookieName);

                    $isLang = ($cookieLangCode !== 'ar') && UserLanguage::where([
                        ['code', $cookieLangCode],
                        ['user_id', $userId]
                    ])->exists();

                    if ($isLang) {

                        $userDashboardLang = UserLanguage::where([
                            ['code', $cookieLangCode],
                            ['user_id', $userId]
                        ])->first();
                    } else {

                        $userDashboardLang = $fallbackLang;

                        if ($userDashboardLang) {
                            Cookie::queue($cookieName, $userDashboardLang->code, 60 * 24 * 30);
                        }
                    }
                } else {

                    $userDashboardLang = $fallbackLang;

                    if ($userDashboardLang) {
                        Cookie::queue($cookieName, $userDashboardLang->code, 60 * 24 * 30);
                    }
                }

                if (!empty($userDashboardLang)) {
                    app()->setLocale('user_' . $userDashboardLang->code);
                }
            }
        } else {

            $default = Language::where('is_default', 1)->where('code', '!=', 'ar')->first()
                ?? Language::where('code', 'en')->first()
                ?? Language::where('code', '!=', 'ar')->first();

            if (!empty($default)) {
                app()->setLocale('user_' . $default->code);
            }
        }

        return $next($request);
    }
}
