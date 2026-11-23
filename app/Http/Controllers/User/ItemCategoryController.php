<?php

namespace App\Http\Controllers\User;

use App\Http\Helpers\UserPermissionHelper;
use Illuminate\Http\Request;
use App\Models\User\Language;
use App\Models\User\UserItemCategory;
use App\Models\User\BasicSetting;
use App\Http\Controllers\Controller;
use App\Http\Helpers\Uploader;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;

class ItemCategoryController extends Controller
{
    public function index(Request $request)
    {
        $reqLang = $request->language;
        if ($reqLang === 'ar') { $reqLang = 'en'; }
        $lang = Language::where('code', $reqLang)->where('user_id', Auth::guard('web')->user()->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
        if (empty($lang)) {
            $lang = Language::where([['user_id', Auth::guard('web')->user()->id], ['is_default', 1]])->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
        }
        if (empty($lang)) {
            $lang = Language::where('user_id', Auth::guard('web')->user()->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
        }

        $lang_id = $lang ? $lang->id : null;
        $current_package = UserPermissionHelper::currentPackagePermission(Auth::guard('web')->user()->id);
        $data['categories_limit'] = $current_package->categories_limit;
        $data['total_categories'] = $lang_id ? UserItemCategory::where('language_id', $lang_id)->where('user_id', Auth::guard('web')->user()->id)->count() : 0;

        $data['itemcategories'] = $lang_id ? UserItemCategory::where('language_id', $lang_id)->where('user_id', Auth::guard('web')->user()->id)->withCount('items')->orderBy('created_at', 'DESC')->paginate(10) : collect();

        $data['lang_id'] = $lang_id;
        return view('user.item.category.index', $data);
    }

    public function store(Request $request)
    {
        
        $current_package = UserPermissionHelper::currentPackagePermission(Auth::guard('web')->user()->id);
        $categories_limit = $current_package->categories_limit;

        $total_categories = UserItemCategory::where('language_id', $request->user_language_id)->where('user_id', Auth::guard('web')->user()->id)->count();
        $total_categories = $total_categories + 1;

        $slug = make_slug($request->name);
        $user_categories = UserItemCategory::where('language_id', $request->user_language_id)->where('user_id', Auth::guard('web')->user()->id)->get();
        foreach ($user_categories as $user_category) {
            if ($user_category->slug == $slug) {
                Session::flash('warning', __('The category already exists'));
                return "success";
            }
        }

        if ($categories_limit < $total_categories) {
            Session::flash('warning', __('Category limit exceeded'));
            return "success";
        }
        $messages = [];
        $rules = [
            'status' => 'required',
            'serial_number' => 'required',
            // 'image' => 'required'
            // 'image' => 'required_without:ai_generated_image',
        ];
        $languages = Language::where('user_id', Auth::guard('web')->user()->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->get();
        $defaulLang = Language::where([['user_id', Auth::guard('web')->user()->id], ['is_default', 1]])->first();
        $rules[$defaulLang->code . '_name'] = 'required|max:255';
        $messages[$defaulLang->code . '_name.required'] = __('The category name field is required for') . ' ' . $defaulLang->name . ' ' . __('language');

        // if ($request->hasFile('image')) {
        //     $rules['image'] = 'mimes:jpeg,png,svg,jpg';
        //     $messages['image.mimes'] = __('Only jpeg,png,svg,jpg files are allowed');
        // }

        // If file exists validate mime
        if ($request->hasFile('image')) {
            $rules['image'] = 'mimes:jpeg,png,svg,jpg,webp,gif|max:5120';
            $messages['image.mimes'] = __('Only jpeg, png, svg, jpg, webp files are allowed');
            $messages['image.max'] = __('Image size cannot exceed 5MB');
        } else {
            $rules['image'] = 'nullable';
        }

        if ($request->hasFile('background_image')) {
            $rules['background_image'] = 'mimes:jpeg,png,svg,jpg,webp,gif|max:5120';
            $messages['background_image.mimes'] = __('Only jpeg, png, svg, jpg, webp files are allowed');
            $messages['background_image.max'] = __('Image size cannot exceed 5MB');
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        //  Custom rule: image file OR ai_generated_image must exist
        $validator->after(function ($v) use ($request) {
            $hasUpload = $request->hasFile('image');
            $hasAi = !empty($request->ai_generated_image);

            if (!$hasUpload && !$hasAi) {
                $v->errors()->add('image', __('The image field is required.'));
            }

            if ($hasUpload) {
                $file = $request->file('image');
                if ($file && $file->isValid() && $file->getClientOriginalExtension() !== 'svg') {
                    $userBs = BasicSetting::where('user_id', Auth::guard('web')->user()->id)->first();
                    $recW = ($userBs && $userBs->theme == 'pet') ? 210 : (($userBs && $userBs->theme == 'jewellery') ? 220 : 100);
                    $recH = ($userBs && $userBs->theme == 'pet') ? 210 : (($userBs && $userBs->theme == 'jewellery') ? 340 : 100);

                    $size = @getimagesize($file->getRealPath());
                    if ($size) {
                        $w = $size[0];
                        $h = $size[1];
                        if ($w != $recW || $h != $recH) {
                            $relation = ($w > $recW || $h > $recH) ? 'larger' : 'smaller';
                            $v->errors()->add('image', __("Image size is :relation than recommended size. Recommended size is :recW x :recH (Uploaded: :w x :h).", [
                                'relation' => $relation,
                                'recW' => $recW,
                                'recH' => $recH,
                                'w' => $w,
                                'h' => $h
                            ]));
                        }
                    }
                }
            }
        });

        if ($validator->fails()) {
            $validator->getMessageBag()->add('error', 'true');
            return response()->json($validator->errors());
        }

        $index_id = uniqid();
        // if ($request->hasFile('image')) {
        //     $file = $request->file('image');
        //     $directory = public_path('assets/front/img/user/items/categories/');
        //     $image_name = Uploader::upload_picture($directory, $file);
        // } else {
        //     $image_name = null;
        // }
        // if ($request->hasFile('background_image')) {
        //     $background_image = $request->file('background_image');
        //     $directory2 = public_path('assets/front/img/user/items/category_background/');
        //     $background_image_name = Uploader::upload_picture($directory2, $background_image);
        // } else {
        //     $background_image_name = null;
        // } 

        $image_name = null;

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $directory = public_path('assets/front/img/user/items/categories/');
            $image_name = Uploader::upload_picture($directory, $file);
        } elseif (!empty($request->ai_generated_image)) {
            // AI generated url/path -> copy to categories folder and return filename
            $directory = public_path('assets/front/img/user/items/categories/');
            $image_name = function_exists('moveAiStorageImageToPublicAssets')
                ? moveAiStorageImageToPublicAssets($request->ai_generated_image, $directory)
                : basename($request->ai_generated_image);
        }

        // =========================
        // BACKGROUND IMAGE HANDLE
        // =========================
        $background_image_name = null;

        if ($request->hasFile('background_image')) {
            $background_image = $request->file('background_image');
            $directory2 = public_path('assets/front/img/user/items/category_background/');
            $background_image_name = Uploader::upload_picture($directory2, $background_image);
        } elseif (!empty($request->ai_generated_bg_image)) {
            $directory2 = public_path('assets/front/img/user/items/category_background/');
            $background_image_name = function_exists('moveAiStorageImageToPublicAssets')
                ? moveAiStorageImageToPublicAssets($request->ai_generated_bg_image, $directory2)
                : basename($request->ai_generated_bg_image);
        }

        foreach ($languages as $language) {
            if ($language->is_default == 1 || $request->filled($language->code . '_name')) {
                $category = new UserItemCategory();
                $category->unique_id = $index_id;
                $category->user_id = Auth::guard('web')->user()->id;
                $category->language_id = $language->id;
                $category->name = $request[$language->code . '_name'];
                $category->slug = make_slug($request[$language->code . '_name']);
                $category->color = $request->color;
                $category->image = $image_name;
                $category->category_background_image = $background_image_name;
                $category->status = $request->status;
                $category->serial_number = $request->serial_number;
                $category->save();
            }
        }

        Session::flash('success', __('Created successfully'));
        return "success";
    }

    public function edit(Request $request, $id)
    {
        $user_id = Auth::guard('web')->user()->id;
        $data['languages'] = Language::where('user_id', $user_id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->get();
        $data['data'] = UserItemCategory::findOrFail($id);

        $current_package = UserPermissionHelper::currentPackagePermission($user_id);
        $categories_limit = $current_package->categories_limit;
        $lang = Language::where('code', $request->language)->where('user_id', $user_id)->first();
        $lang_id = $lang->id;
        $total_categories = UserItemCategory::where('language_id', $lang_id)->where('user_id', $user_id)->count();
        if ($total_categories > $categories_limit) {
            Session::flash('warning', __('Delete category to enable editing'));
            return redirect()->back();
        }
        return view('user.item.category.edit', $data);
    }

    public function update(Request $request)
    {
        $user_id = Auth::guard('web')->user()->id;
        $languages = Language::where('user_id', $user_id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->get();
        $messages = [];
        $rules = [
            'status' => 'required',
            'serial_number' => 'required',
        ];

        $defaulLang = Language::where([['user_id', Auth::guard('web')->user()->id], ['is_default', 1]])->first();
        $rules[$defaulLang->code . '_name'] = 'required|max:255';
        $messages[$defaulLang->code . '_name.required'] = __('The category name field is required for') . ' ' . $defaulLang->name . ' ' . __('language');

        if ($request->hasFile('image')) {
            $rules['image'] = 'mimes:jpeg,png,svg,jpg,webp,gif|max:5120';
            $messages['image.mimes'] = __('Only jpeg, png, svg, jpg, webp files are allowed');
            $messages['image.max'] = __('Image size cannot exceed 5MB');
        }

        if ($request->hasFile('background_image')) {
            $rules['background_image'] = 'mimes:jpeg,png,svg,jpg,webp,gif|max:5120';
            $messages['background_image.mimes'] = __('Only jpeg, png, svg, jpg, webp files are allowed');
            $messages['background_image.max'] = __('Image size cannot exceed 5MB');
        }
        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($v) use ($request, $user_id) {
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                if ($file && $file->isValid() && $file->getClientOriginalExtension() !== 'svg') {
                    $userBs = BasicSetting::where('user_id', $user_id)->first();
                    $recW = ($userBs && $userBs->theme == 'pet') ? 210 : (($userBs && $userBs->theme == 'jewellery') ? 220 : 100);
                    $recH = ($userBs && $userBs->theme == 'pet') ? 210 : (($userBs && $userBs->theme == 'jewellery') ? 340 : 100);

                    $size = @getimagesize($file->getRealPath());
                    if ($size) {
                        $w = $size[0];
                        $h = $size[1];
                        if ($w != $recW || $h != $recH) {
                            $relation = ($w > $recW || $h > $recH) ? 'larger' : 'smaller';
                            $v->errors()->add('image', __("Image size is :relation than recommended size. Recommended size is :recW x :recH (Uploaded: :w x :h).", [
                                'relation' => $relation,
                                'recW' => $recW,
                                'recH' => $recH,
                                'w' => $w,
                                'h' => $h
                            ]));
                        }
                    }
                }
            }
        });

        if ($validator->fails()) {
            $validator->getMessageBag()->add('error', 'true');
            return response()->json($validator->errors());
        }

        $data = UserItemCategory::findOrFail($request->category_id);

        if ($request->hasFile('image')) {
            $directory = public_path('assets/front/img/user/items/categories/');
            @unlink($directory . $data->image);
            $file = $request->file('image');
            $image_name = Uploader::upload_picture($directory, $file);
        } elseif (!empty($request->ai_generated_image)) {
            $directory = public_path('assets/front/img/user/items/categories/');
            @unlink($directory . $data->image);
            $image_name = function_exists('moveAiStorageImageToPublicAssets')
                ? moveAiStorageImageToPublicAssets($request->ai_generated_image, $directory)
                : basename($request->ai_generated_image);
        } else {
            $image_name = $data->image;
        }

        if ($request->hasFile('background_image')) {
            $background_image = $request->file('background_image');
            $directory2 = public_path('assets/front/img/user/items/category_background/');
            @unlink($directory2 . $data->category_background_image);
            $background_image_name = Uploader::upload_picture($directory2, $background_image);
        } elseif (!empty($request->ai_generated_bg_image)) {
            $directory2 = public_path('assets/front/img/user/items/category_background/');
            @unlink($directory2 . $data->category_background_image);
            $background_image_name = function_exists('moveAiStorageImageToPublicAssets')
                ? moveAiStorageImageToPublicAssets($request->ai_generated_bg_image, $directory2)
                : basename($request->ai_generated_bg_image);
        } else {
            $background_image_name = $data->category_background_image;
        }

        $unique_id = !empty($data->unique_id) ? $data->unique_id : uniqid();
        $data->unique_id = $unique_id;
        $data->image = $image_name;
        $data->category_background_image = $background_image_name;
        $data->status = $request->status;
        $data->serial_number = $request->serial_number;
        if ($request->filled('color')) {
            $data->color = $request->color;
        }
        $data->save();

        // Also update all sibling categories with the same unique_id for this user
        UserItemCategory::where('unique_id', $unique_id)
            ->where('user_id', $user_id)
            ->update([
                'image' => $image_name,
                'category_background_image' => $background_image_name,
                'status' => $request->status,
                'serial_number' => $request->serial_number,
            ]);

        foreach ($languages as $language) {
            if ($request->filled($language->code . '_name')) {
                $category = null;
                if (!empty($request[$language->code . '_id'])) {
                    $category = UserItemCategory::where('id', $request[$language->code . '_id'])->first();
                }
                if (empty($category)) {
                    $category = UserItemCategory::where('unique_id', $unique_id)
                        ->where('language_id', $language->id)
                        ->where('user_id', $user_id)
                        ->first();
                }
                if (empty($category)) {
                    if ($language->id == $data->language_id) {
                        $category = $data;
                    } else {
                        $category = new UserItemCategory();
                    }
                }
                $category->unique_id = $unique_id;
                $category->user_id = $user_id;
                $category->language_id = $language->id;
                $category->name = $request[$language->code . '_name'];
                $category->slug = make_slug($request[$language->code . '_name']);
                $category->color = $request->color ?? $data->color;
                $category->image = $image_name;
                $category->category_background_image = $background_image_name;
                $category->status = $request->status;
                $category->serial_number = $request->serial_number;
                $category->save();
            }
        }

        Session::flash('success', __('Updated Successfully'));
        return "success";
    }

    public function feature(Request $request)
    {
        $category = UserItemCategory::findOrFail($request->category_id);
        $category->is_feature = $request->is_feature;
        $category->save();
        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    public function delete(Request $request)
    {
        $category = UserItemCategory::findOrFail($request->category_id);
        if ($category->items()->count() > 0) {
            Session::flash('warning', __('First, delete all the items under the selected categories'));
            return back();
        }

        //delete language wise category
        $categories = UserItemCategory::where('unique_id', $category->unique_id)->get();
        foreach ($categories as $d_category) {
            @unlink(public_path('assets/front/img/user/items/categories/') . $d_category->image);
            $d_category->delete();
            $d_category->subcategories()->delete();
        }
        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->ids;

        foreach ($ids as $id) {
            $pcategory = UserItemCategory::findOrFail($id);
            if ($pcategory->items()->count() > 0) {
                Session::flash('warning', __('First, delete all the items under the selected categories'));
                return "success";
            }
        }
        foreach ($ids as $id) {
            $ItemCategory = UserItemCategory::findOrFail($id);

            //delete language wise category
            $categories = UserItemCategory::where('unique_id', $ItemCategory->unique_id)->get();
            foreach ($categories as $d_category) {
                @unlink(public_path('assets/front/img/user/items/categories/') . $d_category->image);
                $d_category->delete();
                $d_category->subcategories()->delete();
            }
        }

        Session::flash('success', __('Deleted successfully'));
        return "success";
    }


}
