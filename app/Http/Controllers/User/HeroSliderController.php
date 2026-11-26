<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Uploader;
use App\Models\User\BasicExtende;
use App\Models\User\BasicSetting;
use App\Models\User\HeroSlider;
use App\Models\User\Language;
use App\Models\User\ProductHeroSlider;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Purifier;

class HeroSliderController extends Controller
{
    public function sliderVersion(Request $request)
    {
        // first, get the language info from db
        $language = \App\Models\User\Language::where('code', $request->language)->where('user_id', Auth::guard('web')->user()->id)->first();
        if (!$language) {
            $language = \App\Models\User\Language::where('user_id', Auth::guard('web')->user()->id)->where('is_default', 1)->first()
                ?? \App\Models\User\Language::where('user_id', Auth::guard('web')->user()->id)->first();
        }
        $userId = Auth::guard('web')->user()->id;
        $userBs = BasicSetting::where('user_id', $userId)->first();

        // Auto-seed default jewellery sliders for dashboard management if merchant has 0 sliders
        if ($userBs && $userBs->theme == 'jewellery' && $language) {
            $sliderCount = HeroSlider::where('language_id', $language->id)
                ->where('user_id', $userId)
                ->where('is_static', 0)
                ->count();

            if ($sliderCount == 0) {
                $staticHero = \App\Models\User\StaticHeroSection::where('language_id', $language->id)
                    ->where('user_id', $userId)
                    ->first();

                $firstImg = 'jewellery_banner1.png';
                $firstTitle = 'Discover Your Perfect Jewellery';
                $firstSub = 'TIMELESS ELEGANCE';
                $firstText = 'Exquisite designs. Unmatched quality. A touch of luxury for every occasion.';
                $firstBtn = 'Shop the Collection';
                $firstUrl = 'shop';

                if (!empty($staticHero) && !empty($staticHero->background_image) && file_exists(public_path('assets/front/img/hero-section/' . $staticHero->background_image))) {
                    $sourcePath = public_path('assets/front/img/hero-section/' . $staticHero->background_image);
                    $destPath = public_path('assets/front/img/hero_slider/' . $staticHero->background_image);
                    if (!file_exists($destPath)) {
                        @copy($sourcePath, $destPath);
                    }
                    $firstImg = $staticHero->background_image;
                    if (!empty($staticHero->title)) $firstTitle = $staticHero->title;
                    if (!empty($staticHero->subtitle)) $firstText = $staticHero->subtitle;
                    if (!empty($staticHero->button_text)) $firstBtn = $staticHero->button_text;
                    if (!empty($staticHero->button_url)) $firstUrl = $staticHero->button_url;
                }

                $defaultSeed = [
                    [
                        'img' => $firstImg,
                        'title' => $firstTitle,
                        'subtitle' => $firstSub,
                        'text' => $firstText,
                        'btn_name' => $firstBtn,
                        'btn_url' => $firstUrl,
                        'serial_number' => 1,
                    ],
                    [
                        'img' => 'jewellery_banner2.png',
                        'title' => 'Shine Bright With Pure Elegance',
                        'subtitle' => 'HANDCRAFTED PERFECTION',
                        'text' => 'Discover authentic craftsmanship crafted with passion and precision.',
                        'btn_name' => 'Explore Collection',
                        'btn_url' => 'shop',
                        'serial_number' => 2,
                    ],
                    [
                        'img' => 'jewellery_banner3.png',
                        'title' => 'Heritage Of Royal Gold & Diamonds',
                        'subtitle' => 'LUXURY REDEFINED',
                        'text' => 'Graceful designs created to celebrate your most precious memories.',
                        'btn_name' => 'View New Arrivals',
                        'btn_url' => 'shop',
                        'serial_number' => 3,
                    ],
                ];

                foreach ($defaultSeed as $seed) {
                    HeroSlider::create($seed + [
                        'user_id' => $userId,
                        'language_id' => $language->id,
                        'is_static' => 0,
                    ]);
                }
            }
        }

        // then, get the slider version info of that language from db
        $information['sliders'] = HeroSlider::where('language_id', $language->id)
            ->orderBy('serial_number', 'asc')
            ->where('user_id', $userId)
            ->where('is_static', 0)
            ->get();

        $data['ubs'] = $userBs;
        return view('user.home.hero_section.slider_version', $information);
    }
    public function createSlider(Request $request)
    {
        // get the language info from db
        $userId = Auth::guard('web')->user()->id;
        $language = \App\Models\User\Language::where('code', $request->language)->where('user_id', $userId)->first()
            ?? \App\Models\User\Language::where('user_id', $userId)->where('is_default', 1)->first()
            ?? \App\Models\User\Language::where('user_id', $userId)->first();
        $information['language'] = $language;
        return view('user.home.hero_section.create_slider', $information);
    }

    public function storeSliderInfo(Request $request): \Illuminate\Http\RedirectResponse
    {
        $userBs = DB::table('user_basic_settings')->select('theme')->where('user_id', Auth::guard('web')->user()->id)->first();
        $request->validate(
            [
                'title' => 'nullable|max:255',
                'subtitle' => 'nullable|max:255',
                'text' => 'nullable|max:255',
                'btn_name' => 'nullable|max:255',
                'btn_url' => 'nullable|max:255',
                'serial_number' => 'required',
                'slider_img' => in_array($userBs->theme, ['vegetables', 'electronics', 'clothing', 'grocery2', 'jewellery', 'fashion']) ? 'required_without:ai_generated_slider_img|mimes:jpeg,jpg,png,webp,gif|max:10240' : 'nullable|mimes:jpeg,jpg,png,webp,gif|max:10240',
                'ai_generated_slider_img' => 'nullable|string',
                'user_language_id' => 'required',
            ]
        );
        if ($request->hasFile('slider_img')) {
            $request['image_name'] = Uploader::upload_picture(public_path('assets/front/img/hero_slider'), $request->file('slider_img'));
        } elseif (!empty($request->ai_generated_slider_img)) {
            $request['image_name'] = moveAiStorageImageToPublicAssets(
                $request->ai_generated_slider_img,
                public_path('assets/front/img/hero_slider')
            );
        }

        $sliderData = $request->except('language_id', 'img', 'user_id', 'title') + [
            'language_id' => $request->user_language_id,
            'img' => $request->image_name,
            'user_id' => Auth::guard('web')->user()->id,
            'title' => Purifier::clean($request->title, 'youtube')
        ];
        foreach (['title_color', 'subtitle_color', 'text_color', 'btn_bg_color', 'btn_font_color'] as $cf) {
            if (!empty($sliderData[$cf])) {
                $sliderData[$cf] = format_color($sliderData[$cf]);
            }
        }

        try {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('user_hero_sliders', 'title_color')) {
                \Illuminate\Support\Facades\Schema::table('user_hero_sliders', function ($table) {
                    $table->string('title_color', 50)->nullable();
                    $table->string('subtitle_color', 50)->nullable();
                    $table->string('text_color', 50)->nullable();
                    $table->string('btn_bg_color', 50)->nullable();
                    $table->string('btn_font_color', 50)->nullable();
                });
            }
        } catch (\Exception $e) {}

        HeroSlider::create($sliderData);
        Session::flash('success', __('Created successfully'));
        return redirect()->back();
    }

    public function editSlider(Request $request, $id)
    {
        // get the language info from db
        $language = \App\Models\User\Language::where('code', $request->language)->where('user_id', Auth::guard('web')->user()->id)->first();
        $information['language'] = $language;
        // get the slider info from db for update
        $information['slider'] = HeroSlider::findOrFail($id);
        return view('user.home.hero_section.edit_slider', $information);
    }

    public function updateSliderInfo(Request $request, $id): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'slider_img' => 'nullable|mimes:jpeg,jpg,png,webp,gif|max:10240',
            'title' => 'nullable|max:255',
            'subtitle' => 'nullable|max:255',
            'text' => 'nullable|max:255',
            'btn_name' => 'nullable|max:255',
            'btn_url' => 'nullable|max:255',
            'serial_number' => 'required',
        ], [
            'title.max' => __('The title field can contain maximum 255 characters'),
            'subtitle.max' => __('The subtitle field can contain maximum 255 characters'),
            'text.max' => __('The text field can contain maximum 255 characters'),
            'btn_name.max' => __('The button name field can contain maximum 255 characters'),
            'btn_url.max' => __('The button url field can contain maximum 255 characters'),
            'serial_number.required' => __('The serial number field is required'),
        ]);
        $slider = HeroSlider::where('user_id', Auth::guard('web')->user()->id)->where('id', $id)->firstOrFail();
        $request['image_name'] = $slider->img;
        if ($request->hasFile('slider_img')) {
            $request['image_name'] = Uploader::update_picture(public_path('assets/front/img/hero_slider'), $request->file('slider_img'), $slider->img);
        }
        $updateSliderData = $request->except('img', 'title') + [
            'img' => $request['image_name'],
            'title' => Purifier::clean($request->title, 'youtube')
        ];
        foreach (['title_color', 'subtitle_color', 'text_color', 'btn_bg_color', 'btn_font_color'] as $cf) {
            if (!empty($updateSliderData[$cf])) {
                $updateSliderData[$cf] = format_color($updateSliderData[$cf]);
            }
        }

        try {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('user_hero_sliders', 'title_color')) {
                \Illuminate\Support\Facades\Schema::table('user_hero_sliders', function ($table) {
                    $table->string('title_color', 50)->nullable();
                    $table->string('subtitle_color', 50)->nullable();
                    $table->string('text_color', 50)->nullable();
                    $table->string('btn_bg_color', 50)->nullable();
                    $table->string('btn_font_color', 50)->nullable();
                });
            }
        } catch (\Exception $e) {}

        $slider->update($updateSliderData);
        Session::flash('success', __('Updated Successfully'));
        return redirect()->back();
    }

    public function deleteSlider(Request $request)
    {
        $slider = HeroSlider::findOrFail($request->slider_id);
        @unlink(public_path('assets/front/img/hero_slider/') . $slider->img);
        $slider->delete();
        Session::flash('success', __('Deleted successfully'));
        return redirect()->back();
    }

    public function updateStaticSlider(Request $request, $language)
    {
        $lang = \App\Models\User\Language::where('code', $language)->where('user_id', Auth::guard('web')->user()->id)->first()
            ?? \App\Models\User\Language::where('user_id', Auth::guard('web')->user()->id)->where('is_default', 1)->first()
            ?? \App\Models\User\Language::where('user_id', Auth::guard('web')->user()->id)->first();
        $data = HeroSlider::where([
            ['user_id', Auth::guard('web')->user()->id],
            ['language_id', $lang->id],
            ['is_static', 1],
        ])->first();
        if (is_null($data)) {
            $data = new HeroSlider;
        }


        $rules = [];
        if (
            empty($data->slider_img) &&
            !$request->hasFile('slider_img')
        ) {
            $rules['slider_img'] = 'required|mimes:jpeg,jpg,png,webp,gif|max:10240';
        } elseif ($request->hasFile('slider_img')) {
            $rules['slider_img'] = 'mimes:jpeg,jpg,png,webp,gif|max:10240';
        }
        $messages = [
            'slider_img.required' => __('The image field is required')
        ];
        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }
        $image = isset($data) ? $data->img : null;
        $request['image_name'] = $image;
        if ($request->hasFile('slider_img')) {
            $request['image_name'] = Uploader::update_picture(public_path('assets/front/img/hero_slider/'), $request->file('slider_img'), $image);
        }

        $data->img = $request->image_name;
        $data->language_id = $lang->id;

        $data->title = $request->title ?? null;
        $data->text = $request->text ?? null;
        $data->subtitle = $request->subtitle ?? null;
        $data->btn_name = $request->btn_name ?? null;
        $data->btn_url = $request->btn_url ?? null;
        $data->video_url = $request->video_url ?? null;

        $data->is_static = 1;
        $data->user_id = Auth::guard('web')->user()->id;
        $data->save();
        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    public function HeroSecBgImg(Request $request)
    {
        $dataLang = Language::where('code', $request->language)->where('user_id', Auth::guard('web')->user()->id)->first();
        $data = BasicExtende::where('user_id', Auth::guard('web')->user()->id)
            ->where('language_id', $dataLang->id)
            ->select('hero_section_background_image')
            ->first();
        return view('user.home.hero_section.background-image', compact('data', 'dataLang'));
    }

    public function HeroSecBgImgRemove($language_id, Request $request)
    {
        $data = BasicExtende::where('user_id', Auth::guard('web')->user()->id)
            ->where('language_id', $language_id)
            ->first();

        $filePath = public_path('assets/front/img/hero_slider/') . $data->hero_section_background_image;

        // Remove the existing image file if it exists
        if (!empty($data->hero_section_background_image) && file_exists($filePath)) {
            @unlink($filePath);
        }

        $data->update(['hero_section_background_image' => null]);
        session()->flash('success', __('Image remove successfully'));
        return response()->json(['status' => 'success']);
    }

    public function updateHeroSecBgImg(Request $request)
    {
        $lang = Language::where('code', $request->language)->where('user_id', Auth::guard('web')->user()->id)->first();

        $data = BasicExtende::where('user_id', Auth::guard('web')->user()->id)->where('language_id', $lang->id)->first();

        $rules = [];
        if (
            empty($data->hero_section_background_image) &&
            !$request->hasFile('hero_section_background_image') &&
            empty($request->ai_generated_hero_section_background_image)
        ) {
            $rules['hero_section_background_image'] = 'required|mimes:jpeg,jpg,png,webp,gif|max:10240';
        } elseif ($request->hasFile('hero_section_background_image')) {
            $rules['hero_section_background_image'] = 'mimes:jpeg,jpg,png,webp,gif|max:10240';
        }

        $messages = [
            'hero_section_background_image.required' => __('The background image field is required')
        ];
        $validator = Validator::make($request->all(), $rules, $messages);
        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        $image = isset($data) ? $data->hero_section_background_image : null;

        if (is_null($data)) {
            $data = new BasicExtende();
            $data->language_id = $lang->id;
            $data->user_id = Auth::guard('web')->user()->id;
        }

        $image_name = $image;

        if ($request->hasFile('hero_section_background_image')) {
            if (!is_null($image)) {
                $image_name = Uploader::update_picture(public_path('assets/front/img/hero_slider/'), $request->file('hero_section_background_image'), $image);
            } else {
                $image_name = Uploader::upload_picture(public_path('assets/front/img/hero_slider/'), $request->file('hero_section_background_image'));
            }
        } elseif (!empty($request->ai_generated_hero_section_background_image)) {
            $destDir = public_path('assets/front/img/hero_slider/');
            if (!empty($image) && file_exists($destDir . DIRECTORY_SEPARATOR . $image)) {
                @unlink($destDir . DIRECTORY_SEPARATOR . $image);
            }
            $image_name = moveAiStorageImageToPublicAssets(
                $request->ai_generated_hero_section_background_image,
                $destDir
            );
        }

        $data->hero_section_background_image = $image_name;
        $data->save();
        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    public function productSlider()
    {
        $user_id = Auth::guard('web')->user()->id;
        $lang = Language::where([['user_id', $user_id], ['is_default', 1]])->first();

        $data['items'] = DB::table('user_items')->where('user_items.user_id', Auth::guard('web')->user()->id)
            ->Join('user_item_contents', 'user_items.id', '=', 'user_item_contents.item_id')
            ->select('user_items.id AS item_id', 'user_item_contents.title')
            ->orderBy('user_items.id', 'DESC')
            ->where('user_item_contents.language_id', '=', $lang->id)
            ->get();

        $product_sliders = ProductHeroSlider::where('user_id', $user_id)->first();
        if ($product_sliders) {
            $data['added_products'] = json_decode($product_sliders->products, true);
        } else {
            $data['added_products'] = [];
        }
        return view('user.home.hero_section.product-slider', $data);
    }

    public function updateProductSlider(Request $request)
    {
        $user_id = Auth::guard('web')->user()->id;
        $product_sliders = ProductHeroSlider::where('user_id', $user_id)->first();
        if (empty($product_sliders)) {
            $product_sliders = new ProductHeroSlider();
        }
        $product_sliders->user_id = $user_id;
        $product_sliders->products = json_encode($request->products, true);
        $product_sliders->save();
        Session::flash('success', __('Updated Successfully'));
        return back();
    }
}
