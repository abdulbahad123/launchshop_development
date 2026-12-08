<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Uploader;
use App\Models\Language as AdminLanguage;
use App\Models\Timezone;
use App\Models\User\BasicExtende;
use App\Models\User\BasicSetting;
use App\Models\User\Faq;
use App\Models\User\Language;
use App\Models\User\SEO;
use App\Models\User\UserPage;
use App\Rules\ImageMimeTypeRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Artisan;
use Purifier;
use Response;

class BasicController extends Controller
{
    public function themeVersion()
    {
        $userId = Auth::guard('web')->user()->id;
        $data = BasicSetting::where('user_id', $userId)->first();

        return view('user.settings.themes', ['data' => $data]);
    }

    public function updateThemeVersion(Request $request)
    {
        $rule = [
            'theme' => 'required'
        ];

        $validator = Validator::make($request->all(), $rule);

        if ($validator->fails()) {
            return Response::json([
                'errors' => $validator->getMessageBag()->toArray()
            ], 400);
        }

        $user = Auth::guard('web')->user();
        BasicSetting::where('user_id', $user->id)->update(['theme' => $request->theme]);

        // Seed only the selected theme's default banners (preserve products, logo, and content)
        try {
            $exitCode = Artisan::call('template:seed-user', [
                'user'           => $user->id,
                '--source'       => $request->theme,
                '--banners-only' => true,
            ]);
            if ($exitCode !== 0) {
                \Illuminate\Support\Facades\Log::warning('Theme change banner seeding returned code ' . $exitCode . ' for user ' . $user->id . ': ' . Artisan::output());
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Theme change banner seeding failed for user ' . $user->id . ': ' . $e->getMessage());
        }

        Session::flash('success', __('Updated Successfully'));
        return 'success';
    }

    public function breadcrumb(Request $request)
    {
        $authId = Auth::guard('web')->user()->id;
        $uLang = Language::where('code', $request->language)->where('user_id', $authId)->first()
            ?: Language::where('user_id', $authId)->where('is_default', 1)->first()
            ?: Language::where('user_id', $authId)->first();
        $userCurrentLang = $uLang ? $uLang->id : 0;

        $data['breadcrumb'] = BasicExtende::where([['language_id', $userCurrentLang], ['user_id', $authId]])->pluck('breadcrumb')->first();
        $data['u_langs'] = Language::where('user_id', $authId)->get();
        return view('user.settings.breadcrumb', $data);
    }

    public function updatebreadcrumb(Request $request)
    {
        $rules = [
            'ai_generated_breadcrumb' => 'nullable|string',
            'breadcrumb' => ['nullable', new ImageMimeTypeRule()],
        ];

        $request->validate($rules);

        $authId = Auth::guard('web')->user()->id;
        $uLang = Language::where('code', $request->language)->where('user_id', $authId)->first()
            ?: Language::where('user_id', $authId)->where('is_default', 1)->first()
            ?: Language::where('user_id', $authId)->first();
        $userCurrentLang = $uLang ? $uLang->id : 0;

        $dir = public_path('assets/front/img/user/');
        $bss = BasicExtende::where([['language_id', $userCurrentLang], ['user_id', $authId]])->first();
        $filename = null;

        if ($request->hasFile('breadcrumb')) {
            $filename = Uploader::upload_picture($dir, $request->file('breadcrumb'));
        } elseif (!empty($request->ai_generated_breadcrumb)) {
            $filename = moveAiStorageImageToPublicAssets($request->ai_generated_breadcrumb, $dir);
        }

        if (!empty($filename)) {
            if (!is_null($bss) && $bss->breadcrumb) {
                @unlink($dir . $bss->breadcrumb);
            }

            if (is_null($bss)) {
                $bss = new BasicExtende();
                $bss->language_id = $userCurrentLang;
                $bss->user_id = $authId;
            }

            $bss->breadcrumb = $filename;
            $bss->save();
        }
        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    public function generalSettings()
    {
        $data['data'] = BasicSetting::where('user_id', Auth::guard('web')->user()->id)
            ->first();

        $data['timezones'] = Timezone::all();
        $data['dashboard_languages'] = AdminLanguage::get();
        return view('user.settings.general-settings', $data);
    }

    public function updateInfo(Request $request)
    {
        $logo = $request->file('logo');
        $dark_logo = $request->file('dark_logo');
        $mobile_logo = $request->file('mobile_logo');
        $favicon = $request->file('favicon');
        $preloader = $request->file('preloader');
        $webAppImage = $request->file('web_app_image');
        $allowedExts = array('jpg', 'png', 'jpeg', 'gif', 'webp', 'svg');

        $rules = [
            'base_currency_symbol_position' => 'required',
            'logo' => [
                function ($attribute, $value, $fail) use ($logo, $allowedExts) {
                    if (!empty($logo)) {
                        $ext = strtolower($logo->getClientOriginalExtension());
                        if (!in_array($ext, array('jpg', 'png', 'jpeg', 'webp', 'svg'))) {
                            return $fail(__("Only png, jpg, jpeg, webp, svg image is allowed"));
                        }
                    }
                },
            ],
            'dark_logo' => [
                function ($attribute, $value, $fail) use ($dark_logo, $allowedExts) {
                    if (!empty($dark_logo)) {
                        $ext = strtolower($dark_logo->getClientOriginalExtension());
                        if (!in_array($ext, array('jpg', 'png', 'jpeg', 'webp', 'svg'))) {
                            return $fail(__("Only png, jpg, jpeg, webp, svg image is allowed"));
                        }
                    }
                },
            ],
            'mobile_logo' => [
                function ($attribute, $value, $fail) use ($mobile_logo, $allowedExts) {
                    if (!empty($mobile_logo)) {
                        $ext = strtolower($mobile_logo->getClientOriginalExtension());
                        if (!in_array($ext, array('jpg', 'png', 'jpeg', 'webp', 'svg'))) {
                            return $fail(__("Only png, jpg, jpeg, webp, svg image is allowed"));
                        }
                    }
                },
            ],
            'favicon' => [
                function ($attribute, $value, $fail) use ($favicon, $allowedExts) {
                    if (!empty($favicon)) {
                        $ext = strtolower($favicon->getClientOriginalExtension());
                        if (!in_array($ext, array('jpg', 'png', 'jpeg', 'webp', 'ico', 'svg'))) {
                            return $fail(__("Only png, jpg, jpeg, webp, ico, svg image is allowed"));
                        }
                    }
                },
            ],
            'preloader' => [
                function ($attribute, $value, $fail) use ($preloader, $allowedExts) {
                    if (!empty($preloader)) {
                        $ext = strtolower($preloader->getClientOriginalExtension());
                        if (!in_array($ext, array('jpg', 'png', 'jpeg', 'gif', 'webp', 'svg'))) {
                            return $fail(__("Only png, jpg, jpeg, gif, webp, svg image is allowed"));
                        }
                    }
                },
            ],
            'web_app_image' => [
                'nullable',
                'image',
                function ($attribute, $value, $fail) use ($webAppImage, $allowedExts) {
                    if (!empty($webAppImage)) {
                        $ext = strtolower($webAppImage->getClientOriginalExtension());
                        if (!in_array($ext, $allowedExts)) {
                            return $fail(__("Only png, jpg, jpeg, webp image is allowed"));
                        }
                    }
                },
            ],
        ];

        $messages = [];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            $validator->getMessageBag()->add('error', 'true');
            if ($request->ajax()) {
                return response()->json($validator->errors());
            }
            return back()->withErrors($validator)->withInput();
        }

        $bss = BasicSetting::where('user_id', Auth::guard('web')->user()->id)->first();
        $dir = public_path('assets/front/img/user/');
        if ($request->hasFile('logo')) {
            @unlink($dir . $bss->logo);
            $filename = Uploader::upload_picture($dir, $logo);
        } else {
            $filename = $bss->logo;
        }
        if ($request->hasFile('dark_logo')) {
            @unlink($dir . $bss->dark_logo);
            $dark_logo_filename = Uploader::upload_picture($dir, $dark_logo);
        } else {
            $dark_logo_filename = $bss->dark_logo ?? null;
        }
        if ($request->hasFile('mobile_logo')) {
            @unlink($dir . ($bss->mobile_logo ?? ''));
            $mobile_logo_filename = Uploader::upload_picture($dir, $mobile_logo);
        } else {
            $mobile_logo_filename = $bss->mobile_logo ?? null;
        }
        if ($request->hasFile('favicon')) {
            @unlink($dir . $bss->favicon);
            $favicon_name = Uploader::upload_picture($dir, $favicon);
        } else {
            $favicon_name = $bss->favicon;
        }

        if ($request->hasFile('preloader')) {
            @unlink($dir . $bss->preloader);
            $preloader_filename = Uploader::upload_picture($dir, $preloader);
        } else {
            $preloader_filename = $bss->preloader;
        }

        if ($request->hasFile('web_app_image')) {
            @unlink($dir . $bss->web_app_image);
            $web_app_image_filename = Uploader::upload_picture($dir, $webAppImage);
        } else {
            $web_app_image_filename = $bss->web_app_image;
        }

        $updateData = [
            'base_currency_symbol_position' => $request->base_currency_symbol_position,
            'logo' => $filename,
            'dark_logo' => $dark_logo_filename,
            'web_app_image' => $web_app_image_filename,
            'favicon' => $favicon_name,
            'preloader' => $preloader_filename,
            'preloader_status' => $request->preloader_status,
            'base_color' => $request->base_color,
            'timezone' => $request->timezone
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('user_basic_settings', 'mobile_logo')) {
            $updateData['mobile_logo'] = $mobile_logo_filename;
        }

        // Shipped From (Sender / Warehouse) Information
        try {
            if (\Illuminate\Support\Facades\Schema::hasColumn('user_basic_settings', 'sender_name')) {
                $updateData['sender_name'] = $request->sender_name;
                $updateData['sender_email'] = $request->sender_email;
                $updateData['sender_phone'] = $request->sender_phone;
                $updateData['sender_address'] = $request->sender_address;
                $updateData['sender_city'] = $request->sender_city;
                $updateData['sender_state'] = $request->sender_state;
                $updateData['sender_zipcode'] = $request->sender_zipcode;
                $updateData['sender_country'] = $request->sender_country;
            }
        } catch (\Throwable $e) {
            // column check fallback
        }

        BasicSetting::where('user_id', Auth::guard('web')->user()->id)->update($updateData);
        Session::flash('success', __('Updated Successfully'));
        if ($request->ajax()) {
            return 'success';
        }
        return back();
    }

    public function removeImage(Request $request)
    {
        $data = BasicSetting::where('user_id', Auth::guard('web')->user()->id)
            ->first();

        switch ($request->name) {
            case 'favicon':
                @unlink(public_path("assets/front/img/user/") . $data->favicon);
                $data->favicon = null;
                break;

            case 'logo':
                @unlink(public_path("assets/front/img/user/") . $data->logo);
                @unlink(public_path("assets/front/img/footer/") . $data->logo);
                $data->logo = null;
                break;

            case 'dark_logo':
                @unlink(public_path("assets/front/img/user/") . $data->dark_logo);
                $data->dark_logo = null;
                break;

            case 'mobile_logo':
                @unlink(public_path("assets/front/img/user/") . ($data->mobile_logo ?? ''));
                if (\Illuminate\Support\Facades\Schema::hasColumn('user_basic_settings', 'mobile_logo')) {
                    $data->mobile_logo = null;
                }
                break;

            case 'preloader':
                @unlink(public_path("assets/front/img/user/") . $data->preloader);
                $data->preloader = null;
                break;

            case 'web_app_image':
                @unlink(public_path("assets/front/img/user/") . $data->web_app_image);
                $data->web_app_image = null;
                break;
        }
        $data->save();
        Session::flash('success', __('Removed successfully'));
        return response()->json(['status' => 'success']);
    }

    public function seo(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        // first, get the language info from db
        $language = Language::where('code', $request->language)->where('user_id', $userId)->firstOrFail();
        $langId = $language->id;

        // then, get the seo info of that language from db
        $seo = SEO::where('language_id', $langId)->where('user_id', $userId);

        if ($seo->count() == 0) {
            // if seo info of that language does not exist then create a new one
            SEO::create($request->except('language_id', 'user_id') + [
                'language_id' => $langId,
                'user_id' => $userId
            ]);
        }

        $information['language'] = $language;

        // then, get the seo info of that language from db
        $information['data'] = $seo->first();

        $information['decodedKeywords'] = isset($information['data']->custome_page_meta_keyword) ? json_decode($information['data']->custome_page_meta_keyword, true) : '';
        $information['decodedDescriptions'] = isset($information['data']->custome_page_meta_description) ? json_decode($information['data']->custome_page_meta_description, true) : '';

        // get all the languages from db
        $information['langs'] = Language::where('user_id', $userId)->get();
        $information['pages'] = UserPage::where('user_id', $userId)->get();

        return view('user.settings.seo', $information);
    }

    public function updateSEO(Request $request)
    {
        $user_id = Auth::guard('web')->user()->id;
        // first, get the language info from db
        $language = Language::where('code', $request->language)->where('user_id', $user_id)->first();


        $langId = $language->id;

        // then, get the seo info of that language from db
        $seo = SEO::where('language_id', $langId)->where('user_id', $user_id)->first();

        // else update the existing seo info of that language
        $seo->update($request->all());

        Session::flash('success', __('Updated Successfully'));

        return redirect()->back();
    }

    public function faqindex(Request $request)
    {
        $user_id = Auth::guard('web')->user()->id;
        $lang = Language::where('code', $request->language)->where('user_id', $user_id)->first();

        $lang_id = $lang->id;
        $data['faqs'] = Faq::where([['language_id', $lang_id], ['user_id', $user_id]])->orderBy('id', 'DESC')->get();

        $data['lang_id'] = $lang_id;
        return view('user.faq.index', $data);
    }

    public function faqstore(Request $request)
    {
        $rules = [
            'user_language_id' => 'required',
            'question' => 'required|max:255',
            'answer' => 'required',
            'serial_number' => 'required|integer',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $errmsgs = $validator->getMessageBag()->add('error', 'true');
            return response()->json($validator->errors());
        }

        $faq = new Faq;
        $faq->language_id = $request->user_language_id;
        $faq->user_id = Auth::guard('web')->user()->id;
        $faq->question = $request->question;
        $faq->answer = $request->answer;
        $faq->serial_number = $request->serial_number;
        $faq->save();

        Session::flash('success', __('Created successfully'));
        return "success";
    }

    public function faqupdate(Request $request)
    {
        $rules = [
            'question' => 'required|max:255',
            'answer' => 'required',
            'serial_number' => 'required|integer',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $validator->getMessageBag()->add('error', 'true');
            if ($request->ajax()) {
                return response()->json($validator->errors());
            }
            return back()->withErrors($validator)->withInput();
        }

        $faq = Faq::findOrFail($request->faq_id);
        $faq->question = $request->question;
        $faq->answer = $request->answer;
        $faq->serial_number = $request->serial_number;
        $faq->save();

        Session::flash('success', __('Updated Successfully'));
        return "success";
    }

    public function faqdelete(Request $request)
    {

        $faq = Faq::findOrFail($request->faq_id);
        $faq->delete();

        Session::flash('success', __('Deleted successfully'));
        return back();
    }

    public function faqbulkDelete(Request $request)
    {
        $ids = $request->ids;
        foreach ($ids as $id) {
            $faq = Faq::findOrFail($id);
            $faq->delete();
        }
        Session::flash('success', __('Deleted successfully'));
        return "success";
    }


    public function cookieAlert(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        $lang = Language::query()
            ->where('code', $request->language)
            ->where('user_id', $userId)
            ->first();

        $data['userLangs'] = Language::where('user_id', $userId)
            ->get();

        $data['lang_id'] = $lang->id;
        $data['abe'] = BasicExtende::query()
            ->where('user_id', $userId)
            ->where('language_id', $lang->id)
            ->first();
        return view('user.settings.cookie-alert', $data);
    }

    public function updatecookie(Request $request, $langid)
    {
        $userId = Auth::guard('web')->user()->id;
        $request->validate([
            'cookie_alert_status' => 'required',
            'cookie_alert_text' => 'required',
            'cookie_alert_button_text' => 'required|max:255',
        ]);

        $be = BasicExtende::query()
            ->where('user_id', $userId)
            ->where('language_id', $langid)
            ->first();
        if (empty($be)) {
            $be = new BasicExtende();
            $be->language_id = $langid;
            $be->user_id = $userId;
        }
        $be->cookie_alert_status = $request->cookie_alert_status;
        $be->cookie_alert_text = Purifier::clean($request->cookie_alert_text, 'youtube');
        $be->cookie_alert_button_text = $request->cookie_alert_button_text;
        $be->save();

        Session::flash('success', __('Updated Successfully'));
        return back();
    }


    public function maintenance()
    {
        $data = BasicSetting::query()->where('user_id', Auth::guard('web')->user()->id)
            ->select('maintenance_img', 'maintenance_status', 'maintenance_msg', 'bypass_token')
            ->first();

        return view('user.settings.maintenance', ['data' => $data]);
    }


    public function updateMaintenance(Request $request)
    {
        $data = BasicSetting::query()
            ->where('user_id', Auth::guard('web')->user()->id)
            ->select('maintenance_img')
            ->first();

        $rules = $messages = [];

        if (!$request->filled('maintenance_img') && is_null($data->maintenance_img)) {
            $rules['maintenance_img'] = 'required';
            $messages['maintenance_img.required'] = __('The maintenance image field is required.');
        }
        if ($request->hasFile('maintenance_img')) {
            $rules['maintenance_img'] = new ImageMimeTypeRule();
        }

        $rules['maintenance_status'] = 'required';
        $rules['maintenance_msg'] = 'required';

        $messages['maintenance_msg.required'] = __('The maintenance message field is required.');
        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->getMessageBag()
            ], 400);
        }
        if ($request->hasFile('maintenance_img')) {
            $directory = public_path('assets/user-front/images/');
            $imageName = Uploader::update_picture($directory, $request->file('maintenance_img'), $data->maintenance_img);
        }
        BasicSetting::query()->updateOrInsert(
            ['user_id' => Auth::guard('web')->user()->id],
            $request->except(['_token', 'user_id', 'maintenance_img', 'maintenance_msg']) + [
                'maintenance_img' => $request->hasFile('maintenance_img') ? $imageName : $data->maintenance_img,
                'maintenance_msg' => Purifier::clean($request->maintenance_msg),
                'user_id' => Auth::guard('web')->user()->id
            ]
        );

        session()->flash('success', __('Maintenance Info updated successfully'));
        return "success";
    }

    public function userNotFoundPage(Request $request)
    {
        // first, get the language info from db
        $language = Language::where('code', $request->language)->where('user_id', Auth::guard('web')->user()->id)->first();

        $data =  DB::table('user_basic_extendes')
            ->where([['user_id', Auth::guard('web')->user()->id], ['language_id', $language->id]])
            ->select('user_not_found_title', 'user_not_found_subtitle')
            ->first();

        $image = BasicSetting::query()
            ->where('user_id', Auth::guard('web')->user()->id)
            ->pluck('page_not_found_image')
            ->first();

        return view('user.404', compact('data', 'image'));
    }

    public function updateUserNotFoundPage(Request $request)
    {
        $user = Auth::guard('web')->user();

        // Fetch language and existing settings
        $language = Language::where('code', $request->language)
            ->where('user_id', $user->id)
            ->first();

        $data = BasicSetting::query()
            ->where('user_id', $user->id)
            ->select('page_not_found_image')
            ->first();

        // Validation rules and messages
        $rules = [
            'user_not_found_title' => 'required|max:255',
            'user_not_found_subtitle' => 'required|max:255',
            'ai_generated_image' => 'nullable|string',
        ];
        $messages = [];

        if (
            !$request->hasFile('page_not_found_image') &&
            empty($request->ai_generated_image) &&
            (is_null($data) || is_null($data->page_not_found_image))
        ) {
            $rules['page_not_found_image'] = 'required';
            $messages['page_not_found_image.required'] = 'The image field is required.';
        }

        if ($request->hasFile('page_not_found_image')) {
            $rules['page_not_found_image'] = new ImageMimeTypeRule();
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->getMessageBag()], 400);
        }

        // Handle image upload if necessary
        $imageName = $data->page_not_found_image ?? null;

        if ($request->hasFile('page_not_found_image')) {
            $directory = public_path('assets/user-front/images/');
            $imageName = is_null($imageName)
                ? Uploader::upload_picture($directory, $request->file('page_not_found_image'))
                : Uploader::update_picture($directory, $request->file('page_not_found_image'), $imageName);
        } elseif (!empty($request->ai_generated_image)) {
            $directory = public_path('assets/user-front/images/');
            if (!empty($imageName) && file_exists($directory . DIRECTORY_SEPARATOR . $imageName)) {
                @unlink($directory . DIRECTORY_SEPARATOR . $imageName);
            }
            $imageName = moveAiStorageImageToPublicAssets($request->ai_generated_image, $directory);
        }

        // Update BasicExtende
        BasicExtende::updateOrInsert(
            ['user_id' => $user->id, 'language_id' => $language->id],
            $request->except(['_token', 'page_not_found_image', 'ai_generated_image']) + [
                'user_not_found_title' => $request->user_not_found_title,
                'user_not_found_subtitle' => $request->user_not_found_subtitle,
                'user_id' => $user->id,
            ]
        );

        BasicSetting::where('user_id', $user->id)
            ->update(['page_not_found_image' => $imageName]);

        session()->flash('success', __('Updated successfully'));
        return "success";
    }

}
