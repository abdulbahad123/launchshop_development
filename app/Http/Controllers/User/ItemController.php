<?php

namespace App\Http\Controllers\User;

use App\Http\Helpers\UserPermissionHelper;
use App\Models\User\UserCurrency;
use Illuminate\Http\Request;
use App\Models\User\Language;
use App\Models\User\UserItem;
use App\Http\Helpers\Uploader;
use App\Models\User\UserItemImage;
use Illuminate\Support\Facades\DB;
use Mews\Purifier\Facades\Purifier;
use App\Http\Controllers\Controller;
use App\Http\Helpers\BasicMailer;
use App\Http\Helpers\Common;
use App\Models\User;
use App\Models\User\ProductVariantOption;
use App\Models\User\ProductVariantOptionContent;
use App\Models\User\ProductVariation;
use App\Models\User\ProductVariationContent;
use App\Models\User\UserItemContent;
use Illuminate\Support\Facades\Auth;
use App\Models\User\UserItemCategory;
use App\Models\User\UserItemReview;
use Illuminate\Support\Facades\Session;
use App\Models\User\UserItemSubCategory;
use App\Models\User\UserItemVariation;
use App\Models\User\UserOrder;
use App\Models\Variant;
use App\Models\VariantContent;
use App\Models\VariantOption;
use App\Models\VariantOptionContent;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Facades\Image;
use App\Models\User\UserShopSetting;
use Illuminate\Validation\Rule;

class ItemController extends Controller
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
        $data['item_limit'] = $current_package->product_limit;
        $data['total_item'] = $lang_id ? UserItemContent::where('language_id', $lang_id)->where('user_id', Auth::guard('web')->user()->id)->count() : 0;
        $title = null;
        if ($request->filled('title')) {
            $title = $request->title;
        }

        $matchingCatIds = [];
        if ($request->filled('category_id')) {
            $selCat = UserItemCategory::find($request->category_id);
            if ($selCat && !empty($selCat->unique_id)) {
                $matchingCatIds = UserItemCategory::where('unique_id', $selCat->unique_id)->pluck('id')->toArray();
            } else {
                $matchingCatIds = [$request->category_id];
            }
        }

        $data['items'] = $lang_id ? DB::table('user_items')->where('user_items.user_id', Auth::guard('web')->user()->id)
            ->Join('user_item_contents', 'user_items.id', '=', 'user_item_contents.item_id')
            ->join('user_item_categories', 'user_item_contents.category_id', '=', 'user_item_categories.id')
            ->select('user_items.*', 'user_items.id AS item_id', 'user_item_contents.*', 'user_item_categories.name AS category')
            ->orderBy('user_items.id', 'DESC')
            ->where('user_item_contents.language_id', '=', $lang_id)
            ->where('user_item_categories.language_id', '=', $lang_id)
            ->when($title, function ($query) use ($title) {
                return $query->where('user_item_contents.title', 'LIKE', '%' . $title . '%');
            })
            ->when(!empty($matchingCatIds), function ($query) use ($matchingCatIds) {
                return $query->whereIn('user_item_contents.category_id', $matchingCatIds);
            })
            ->paginate(10) : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
        $data['lang_id'] = $lang_id;
        $data['currency'] = UserCurrency::where('user_id', Auth::guard('web')->user()->id)->where('is_default', 1)->first();
        return view('user.item.index', $data);
    }


    public function type(Request $request)
    {
        $user_id = Auth::guard('web')->user()->id;
        $data['digitalCount'] = UserItem::where([['type', 'digital'], ['user_id', $user_id]])->count();
        $data['physicalCount'] = UserItem::where([['type', 'physical'], ['user_id', $user_id]])->count();
        return view('user.item.type', $data);
    }

    public function create(Request $request)
    {
        $reqLang = $request->language;
        if ($reqLang === 'ar') { $reqLang = 'en'; }
        $data['lang'] = Language::where('code', $reqLang)->where('user_id', Auth::guard('web')->user()->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
        if (empty($data['lang'])) {
            $data['lang'] = Language::where([['user_id', Auth::guard('web')->user()->id], ['is_default', 1]])->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first()
                ?? Language::where('user_id', Auth::guard('web')->user()->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
        }
        $data['languages'] = Language::where('user_id', Auth::guard('web')->user()->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->get();
        $data['currency'] = UserCurrency::where('user_id', Auth::guard('web')->user()->id)->where('is_default', 1)->first();

        $data['categories'] = UserItemCategory::where('language_id', $data['lang']->id)
            ->where('user_id', Auth::guard('web')->user()->id)
            ->where('status', 1)
            ->orderBy('name', 'asc')
            ->get();

        return view('user.item.create', $data);
    }

    public function uploadUpdate(Request $request, $id)
    {
        $img = $request->file('file');
        $allowedExts = array('jpg', 'png', 'jpeg');
        $rules = [
            'file' => [
                function ($attribute, $value, $fail) use ($img, $allowedExts) {
                    if (!empty($img)) {
                        $ext = $img->getClientOriginalExtension();
                        if (!in_array($ext, $allowedExts)) {
                            return $fail(__("Only png, jpg, jpeg image is allowed"));
                        }
                    }
                },
            ],
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $validator->getMessageBag()->add('error', 'true');
            return response()->json(['errors' => $validator->errors(), 'id' => 'slider']);
        }
        $product = UserItem::findOrFail($id);
        if ($request->hasFile('file')) {
            $dir = public_path('assets/front/img/product/featured/');
            @unlink($dir . $product->feature_image);
            $product->feature_image = Uploader::upload_picture($dir, $request->file('file'));
            $product->save();
        }
        return response()->json(['status' => "success", "image" => "Product image", 'product' => $product]);
    }
    public function getCategory($langid)
    {
        $category = UserItemCategory::where('language_id', $langid)->where('status', 1)->get();
        return $category;
    }

    public function store(Request $request)
    {
    
 
        $current_package = UserPermissionHelper::currentPackagePermission(Auth::guard('web')->user()->id);
        $item_limit = $current_package->product_limit;

        $total_item = UserItem::where('user_id', Auth::guard('web')->user()->id)->count();
        $total_item = $total_item + 1;

        if ($item_limit < $total_item) {
            Session::flash('warning', __('Item Limit Exceeded'));
            return 'success';
        }

        $languages = Language::where('user_id', Auth::guard('web')->user()->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->get();
        $defaulLang = Language::where([['user_id', Auth::guard('web')->user()->id], ['is_default', 1]])->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first()
            ?? Language::where('user_id', Auth::guard('web')->user()->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
        $messages = [];
        $rules = [];
        $allowedExtensions = array('jpg', 'jpeg', 'png', 'svg', 'webp');
        $rules['image'] = [
            'required',
            function ($attribute, $value, $fail) use ($allowedExtensions, $request) {
                $images = $request->input('image', []);
                if (!empty($images) && is_array($images)) {
                    foreach ($images as $img) {
                        if (!is_string($img)) continue;
                        $n = strrpos($img, ".");
                        $ext = strtolower(($n === false) ? "" : substr($img, $n + 1));
                        if (!empty($ext) && !in_array($ext, $allowedExtensions)) {
                            $fail(__('Only jpeg,png,svg,jpg,webp files are allowed'));
                            break;
                        }
                    }
                }
            }
        ];
        // $rules['thumbnail'] = 'required';
        $rules['thumbnail'] = 'required_without:ai_generated_image';
        // if product type is 'physical'
        if ($request->type == 'physical') {
            $rules['stock'] = 'required';
            $rules['sku'] = [
                'required',
                Rule::unique('user_items', 'sku')->where(function ($query) {
                    return $query->where('user_id', Auth::guard('web')->user()->id);
                })
            ];
        }
        $rules['status'] = 'required';
        // pplimorp
        $rules['current_price'] = 'required|numeric|min:0.01';
        $rules['previous_price'] = 'nullable|numeric|min:0.01';
        $rules['category'] = 'required';
        $messages['image.required'] = __('The slider Image is required') . '.';

        $catUIds = [];
        $catUIds = UserItemCategory::where('id', $request->category)
            ->pluck('unique_id')->toArray();

        $categoryLangIds = UserItemCategory::whereIn('unique_id', $catUIds)->pluck('language_id')->toArray();

        foreach ($languages as $language) {
            $code = $language->code;
            if (
                $language->is_default == 1 ||
                $request->input($code . '_title') ||
                $request->input($code . '_label_id') ||
                $request->input($code . '_summary') ||
                $request->input($code . '_description') ||
                $request->input($code . '_meta_keywords') ||
                $request->input($code . '_meta_description')
            ) {
                $rules[$code . '_title'] = [
                    'required',
                    'max:255',
                    function ($attribute, $value, $fail) use ($language, $request, $code) {
                        $titleVal = $request->input($code . '_title');
                        if (!empty($titleVal)) {
                            $slug = make_slug($titleVal);
                            if (!empty($slug)) {
                                $ics = UserItemContent::where('language_id', $language->id)->where('user_id', Auth::guard('web')->user()->id)->get();
                                foreach ($ics as $key => $ic) {
                                    if (!empty($ic->slug) && strtolower($slug) == strtolower($ic->slug)) {
                                        $fail(__('The title field must be unique for') . ' ' . $language->name . ' ' . __('language'));
                                    }
                                }
                            }
                        }
                    }
                ];
                $rules[$code . '_summary'] = 'required';
                $rules[$code . '_description'] = 'required';
            }
            $messages[$language->code . '_title.required'] = __('The title field is required for') . ' ' . $language->name . ' ' . __('language');
            $messages[$language->code . '_summary.required'] = __('The summary field is required for') . ' ' . $language->name . ' ' . __('language');
            $messages[$language->code . '_description.required'] = __('The description field is required for') . ' ' . $language->name . ' ' . __('language');
        }

        // if product type is 'digital'
        if ($request->type == 'digital') {
            $rules['file_type'] = 'required';
            // if 'file upload' is chosen
            if ($request->has('file_type') && $request->file_type == 'upload') {
                $rules['download_file'] = 'required|mimes:zip';
            } elseif ($request->has('file_type') && $request->file_type == 'link') {
                $rules['download_link'] = 'required';
            }
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($v) use ($request) {
            if ($request->hasFile('thumbnail')) {
                $file = $request->file('thumbnail');
                if ($file && $file->isValid() && $file->getClientOriginalExtension() !== 'svg') {
                    $size = @getimagesize($file->getRealPath());
                    if ($size) {
                        $w = $size[0];
                        $h = $size[1];
                        $recW = 500;
                        $recH = 500;
                        if ($w != $recW || $h != $recH) {
                            $relation = ($w > $recW || $h > $recH) ? 'larger' : 'smaller';
                            $v->errors()->add('thumbnail', __("Image size is :relation than recommended size. Recommended size is :recW x :recH (Uploaded: :w x :h).", [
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
            return Response::json([
                'errors' => $validator->getMessageBag()->toArray()
            ], 400);
        }

        // if the type is digital && 'upload file' method is selected, then store the downloadable file
        if ($request->type == 'digital' && $request->file_type == 'upload') {
            if ($request->hasFile('download_file')) {
                $digitalFile = $request->file('download_file');
                $filename = time() . '-' . uniqid() . "." . $digitalFile->extension();
                $directory = storage_path('/digital_products');
                @mkdir($directory, 0775, true);
                $digitalFile->move($directory, $filename);
            }
        }

        try {
            $user_currency = UserCurrency::where('is_default', 1)->where('user_id', Auth::guard('web')->user()->id)->first();
            if (empty($user_currency)) {
                $user_currency = UserCurrency::where('user_id', Auth::guard('web')->user()->id)->first();
            }
            if (empty($user_currency)) {
                $user_currency = UserCurrency::create([
                    'user_id' => Auth::guard('web')->user()->id,
                    'text' => 'INR',
                    'symbol' => '₹',
                    'value' => '1',
                    'is_default' => 1,
                    'text_position' => 'left',
                    'symbol_position' => 'left',
                ]);
            }
            $currency_id = $user_currency->id;

            $thumbnail_name = null;
            $item = new UserItem();
            $thumbnail = $request->file('thumbnail');
            if ($request->hasFile('thumbnail')) {
                $dir = public_path('assets/front/img/user/items/thumbnail/');
                $thumbnail_name = Uploader::upload_webp($dir, $thumbnail, uniqid(), 500, 500, 82);
            } elseif (!empty($request->ai_generated_image)) {
                $thumbnail_name = moveAiStorageImageToPublicAssets(
                    $request->ai_generated_image,
                    public_path('assets/front/img/user/items/thumbnail/')
                );
            }

            $sliderDir = public_path('assets/front/img/user/items/slider-images/');
            @mkdir($sliderDir, 0775, true);
            $item->user_id = Auth::guard('web')->user()->id;
            $item->stock = $request->stock;
            $item->sku = $request->sku;
            $item->thumbnail = $thumbnail_name;
            $item->status = $request->status;
            $item->current_price = $request->current_price;
            $item->previous_price = $request->previous_price;
            $item->currency_id = $currency_id;
            $item->type = $request->type;
            $item->download_file = $filename ?? null;
            $item->download_link = $request->download_link;
            $item->background_color = $request->background_color;
            $item->save();
            if (!empty($request->image) && is_array($request->image)) {
                foreach ($request->image as $value) {
                    if (!empty($value)) {
                        UserItemImage::create([
                            'item_id' => $item->id,
                            'image' => $value,
                        ]);
                    }
                }
            }
            // store varations as json
            $selectedCategory = UserItemCategory::where('id', $request->category)->first();
            $catUnique_id = $selectedCategory ? $selectedCategory->unique_id : null;
            $selectedSubCategory = !empty($request->subcategory) ? UserItemSubCategory::where('id', $request->subcategory)->first() : null;
            $subcatUnique_id = $selectedSubCategory ? $selectedSubCategory->unique_id : null;

            foreach ($languages as $language) {
                $code = $language->code;
                if (
                    $language->is_default == 1 ||
                    $request->input($code . '_title') ||
                    $request->input($code . '_label_id') ||
                    $request->input($code . '_summary') ||
                    $request->input($code . '_description') ||
                    $request->input($code . '_meta_keywords') ||
                    $request->input($code . '_meta_description')
                ) {
                    $categoryId = null;
                    if ($selectedCategory) {
                        $categoryObj = UserItemCategory::where([['language_id', $language->id], ['unique_id', $catUnique_id]])->first();
                        if (!$categoryObj) {
                            $categoryObj = new UserItemCategory();
                            $categoryObj->unique_id = $selectedCategory->unique_id;
                            $categoryObj->user_id = Auth::guard('web')->user()->id;
                            $categoryObj->language_id = $language->id;
                            $categoryObj->name = $selectedCategory->name;
                            $categoryObj->slug = make_slug($selectedCategory->name);
                            $categoryObj->color = $selectedCategory->color;
                            $categoryObj->image = $selectedCategory->image;
                            $categoryObj->category_background_image = $selectedCategory->category_background_image;
                            $categoryObj->status = $selectedCategory->status;
                            $categoryObj->serial_number = $selectedCategory->serial_number;
                            $categoryObj->save();
                        }
                        $categoryId = $categoryObj->id;
                    }

                    $subcategoryId = null;
                    if ($selectedSubCategory) {
                        $subCategoryObj = UserItemSubCategory::where([['language_id', $language->id], ['unique_id', $subcatUnique_id]])->first();
                        if (!$subCategoryObj) {
                            $subCategoryObj = new UserItemSubCategory();
                            $subCategoryObj->unique_id = $selectedSubCategory->unique_id;
                            $subCategoryObj->user_id = Auth::guard('web')->user()->id;
                            $subCategoryObj->language_id = $language->id;
                            $subCategoryObj->category_id = $categoryId;
                            $subCategoryObj->name = $selectedSubCategory->name;
                            $subCategoryObj->slug = make_slug($selectedSubCategory->name);
                            $subCategoryObj->status = $selectedSubCategory->status;
                            $subCategoryObj->serial_number = $selectedSubCategory->serial_number;
                            $subCategoryObj->save();
                        }
                        $subcategoryId = $subCategoryObj->id;
                    }

                    $adContent = new UserItemContent();
                    $adContent->item_id = $item->id;
                    $adContent->user_id = Auth::guard('web')->user()->id;
                    $adContent->language_id = $language->id;
                    $adContent->category_id = $categoryId;
                    $adContent->subcategory_id = $subcategoryId;
                    $adContent->label_id = $request->input($code . '_label_id');
                    $titleInput = $request->input($code . '_title');
                    $adContent->title = $titleInput;
                    $adContent->slug = !empty($titleInput) ? make_slug($titleInput) : '';
                    $adContent->summary = Purifier::clean($request->input($code . '_summary', ''), 'youtube');
                    $adContent->description = Purifier::clean($request->input($code . '_description', ''), 'youtube');
                    $adContent->meta_keywords = $request->input($code . '_meta_keywords');
                    $adContent->meta_description = $request->input($code . '_meta_description');
                    $adContent->save();
                }
            }
            Session::flash('success', __('Created successfully'));
            return 'success';
        } catch (\Throwable $e) {
            \Log::error('Item store error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return Response::json([
                'errors' => [
                    'system_error' => [$e->getMessage()]
                ]
            ], 500);
        }
    }
    public function edit(Request $request, $id)
    {
        $user_id = Auth::guard('web')->user()->id;
        $reqLang = $request->language;
        if ($reqLang === 'ar') { $reqLang = 'en'; }
        $lang = Language::where('code', $reqLang)->where('user_id', $user_id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
        if (empty($lang)) {
            $lang = Language::where([['user_id', $user_id], ['is_default', 1]])->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first()
                ?? Language::where('user_id', $user_id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->first();
        }
        $currentLang = $lang ? $lang->id : 0;
        $data['languages'] = Language::where('user_id', $user_id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->get();
        $data['item'] = UserItem::where([['id', $id], ['user_id', $user_id]])->firstOrFail();

        $data['title'] = UserItemContent::where([['item_id', $data['item']->id], ['language_id', $currentLang]])->pluck('title')->first();

        $current_package = UserPermissionHelper::currentPackagePermission($user_id);
        $item_limit = $current_package->product_limit;
        $data['lang'] = $lang;
        $total_item = UserItem::where('user_id', $user_id)->count();
        if ($total_item > $item_limit) {
            Session::flash('warning', __('Delete item to enable editing'));
            return redirect()->back()->with('success');
        }

        $data['currency'] = UserCurrency::where('user_id', $user_id)->where('is_default', 1)->first();

        return view('user.item.edit', $data);
    }

    public function update(Request $request)
    {
        $item = UserItem::findOrFail($request->item_id);
        // if product type is 'physical'
        if ($item->type == 'physical') {
            $rules['stock'] = 'required';
            $rules['sku'] = [
                'required',
                Rule::unique('user_items', 'sku')->where(function ($query) {
                    return $query->where('user_id', Auth::guard('web')->user()->id);
                })->ignore($item->id)
            ];
        }
        $allowedExtensions = array('jpg', 'jpeg', 'png', 'svg');
        $sliderImgURLs = array_key_exists("image", $request->all()) && count($request->image) > 0 ? $request->image : [];
        $sliderImgExts = [];
        // get all the slider images extension
        if (!empty($sliderImgURLs)) {
            foreach ($sliderImgURLs as $sliderImgURL) {
                $n = strrpos($sliderImgURL, ".");
                $extension = ($n === false) ? "" : substr($sliderImgURL, $n + 1);
                array_push($sliderImgExts, $extension);
            }
        }
        if (array_key_exists("image", $request->all()) && count($request->image) > 0) {
            $rules['image'] = function ($attribute, $value, $fail) use ($allowedExtensions, $sliderImgExts) {
                foreach ($sliderImgExts as $sliderImgExt) {
                    if (!in_array($sliderImgExt, $allowedExtensions)) {
                        $fail(__('Only jpeg,png,svg,jpg files are allowed'));
                        break;
                    }
                }
            };
        }
        $languages = Language::where('user_id', Auth::guard('web')->user()->id)->where('code', '!=', 'ar')->where('rtl', '!=', 1)->get();
        $messages = [];
        $rules['current_price'] = 'required|numeric|min:0.01';
        $rules['previous_price'] = 'nullable|numeric|min:0.01';
        $rules['category'] = 'required';

        $catUIds = [];
        $catUIds = UserItemCategory::where('id', $request->category)
            ->pluck('unique_id')->toArray();

        $categoryLangIds = UserItemCategory::whereIn('unique_id', $catUIds)->pluck('language_id')->toArray();

        foreach ($languages as $language) {
            $code = $language->code;
            $langName = ' ' . $language->name . ' ' . __('language');
            if (
                $language->is_default == 1 ||
                $request->input($code . '_title') ||
                $request->input($code . '_label_id') ||
                $request->input($code . '_summary') ||
                $request->input($code . '_description') ||
                $request->input($code . '_meta_keywords') ||
                $request->input($code . '_meta_description')
            ) {
                $rules[$code . '_title'] = [
                    'required',
                    'max:255',
                    function ($attribute, $value, $fail) use ($language, $request, $code) {
                        $titleVal = $request->input($code . '_title');
                        if (!empty($titleVal)) {
                            $slug = make_slug($titleVal);
                            if (!empty($slug)) {
                                $ics = UserItemContent::where('language_id', $language->id)->where('user_id', Auth::guard('web')->user()->id)->where('item_id', '<>', $request->item_id)->get();
                                foreach ($ics as $key => $ic) {
                                    if (!empty($ic->slug) && strtolower($slug) == strtolower($ic->slug)) {
                                        $fail(__('The title field must be unique for') . ' ' . $language->name . ' ' . __('language'));
                                    }
                                }
                            }
                        }
                    }
                ];

                $rules[$code . '_summary'] = 'required';
                $rules[$code . '_description'] = 'required';
            }
            $messages[$code . '_title.required'] = __('The title field is required for') . $langName;
            $messages[$code . '_summary.required'] = __('The summary field is required for') . $langName;
            $messages[$code . '_description.required'] = __('The description field is required for') . $langName;
        }


        // if product type is 'digital'
        if ($item->type == 'digital') {
            // if 'file upload' is chosen
            if ($request->has('file_type') && $request->file_type == 'upload') {
                if (empty($item->download_file)) {
                    $rules['download_file'] = 'required|mimes:zip';
                }
            }
            // if 'file donwload link' is chosen
            elseif ($request->has('file_type') && $request->file_type == 'link') {
                $rules['download_link'] = 'required';
            }
        }
        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($v) use ($request) {
            if ($request->hasFile('thumbnail')) {
                $file = $request->file('thumbnail');
                if ($file && $file->isValid() && $file->getClientOriginalExtension() !== 'svg') {
                    $size = @getimagesize($file->getRealPath());
                    if ($size) {
                        $w = $size[0];
                        $h = $size[1];
                        $recW = 500;
                        $recH = 500;
                        if ($w != $recW || $h != $recH) {
                            $relation = ($w > $recW || $h > $recH) ? 'larger' : 'smaller';
                            $v->errors()->add('thumbnail', __("Image size is :relation than recommended size. Recommended size is :recW x :recH (Uploaded: :w x :h).", [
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
            return Response::json([
                'errors' => $validator->getMessageBag()->toArray()
            ], 400);
        }

        if (!empty($sliderImgURLs)) {
            foreach ($sliderImgURLs as $sliderImgURL) {
                $n = strrpos($sliderImgURL, ".");
                $extension = ($n === false) ? "" : substr($sliderImgURL, $n + 1);
                array_push($sliderImgExts, $extension);
            }
        }

        // if the type is digital && 'upload file' method is selected, then store the downloadable file
        if ($request->type == 'digital' && $request->file_type == 'upload') {
            if ($request->hasFile('download_file')) {
                $digitalFile = $request->file('download_file');
                $filename = time() . '-' . uniqid() . "." . $digitalFile->extension();
                $directory = storage_path('digital_products/');
                @mkdir($directory, 0775, true);
                @unlink($directory . $item->download_file);
                $digitalFile->move($directory, $filename);
            }
        }

        //also if user update file to link delete prevous file
        if ($request->type == 'digital' && $request->file_type == 'link') {
            @unlink(storage_path('digital_products/') . $item->download_file);
        }

        $thumbnail = $request->file('thumbnail');
        if ($request->hasFile('thumbnail')) {
            $dir = public_path('assets/front/img/user/items/thumbnail/');
            if (!empty($item->thumbnail) && file_exists($dir . $item->thumbnail)) {
                @unlink($dir . $item->thumbnail);
            }
            $thumbnail_name = Uploader::upload_webp($dir, $thumbnail, uniqid(), 500, 500, 82);
        }

        $item->stock = $request->stock;
        $item->sku = $request->sku;
        $item->status = $request->status;
        $item->thumbnail = $request->hasFile('thumbnail') ? $thumbnail_name : $item->thumbnail;
        $item->current_price = $request->current_price;
        $item->previous_price = $request->previous_price;
        $item->type = $request->type;
        $item->download_file = $filename ?? null;
        $item->download_link = $request->download_link;
        $item->background_color = $request->background_color;
        $item->save();
        if (!empty($request->image) && is_array($request->image)) {
            foreach ($request->image as $value) {
                if (!empty($value)) {
                    UserItemImage::create([
                        'item_id' => $item->id,
                        'image' => $value,
                    ]);
                }
            }
        }

        $selectedCategory = UserItemCategory::where('id', $request->category)->first();
        $catUnique_id = $selectedCategory ? $selectedCategory->unique_id : null;
        $selectedSubCategory = !empty($request->subcategory) ? UserItemSubCategory::where('id', $request->subcategory)->first() : null;
        $subcatUnique_id = $selectedSubCategory ? $selectedSubCategory->unique_id : null;

        foreach ($languages as $language) {
            $code = $language->code;
            $categoryId = null;
            if ($selectedCategory) {
                $categoryObj = UserItemCategory::where([['language_id', $language->id], ['unique_id', $catUnique_id]])->first();
                if (!$categoryObj) {
                    $categoryObj = new UserItemCategory();
                    $categoryObj->unique_id = $selectedCategory->unique_id;
                    $categoryObj->user_id = Auth::guard('web')->user()->id;
                    $categoryObj->language_id = $language->id;
                    $categoryObj->name = $selectedCategory->name;
                    $categoryObj->slug = make_slug($selectedCategory->name);
                    $categoryObj->color = $selectedCategory->color;
                    $categoryObj->image = $selectedCategory->image;
                    $categoryObj->category_background_image = $selectedCategory->category_background_image;
                    $categoryObj->status = $selectedCategory->status;
                    $categoryObj->serial_number = $selectedCategory->serial_number;
                    $categoryObj->save();
                }
                $categoryId = $categoryObj->id;
            }

            $subcategoryId = null;
            if ($selectedSubCategory) {
                $subCategoryObj = UserItemSubCategory::where([['language_id', $language->id], ['unique_id', $subcatUnique_id]])->first();
                if (!$subCategoryObj) {
                    $subCategoryObj = new UserItemSubCategory();
                    $subCategoryObj->unique_id = $selectedSubCategory->unique_id;
                    $subCategoryObj->user_id = Auth::guard('web')->user()->id;
                    $subCategoryObj->language_id = $language->id;
                    $subCategoryObj->category_id = $categoryId;
                    $subCategoryObj->name = $selectedSubCategory->name;
                    $subCategoryObj->slug = make_slug($selectedSubCategory->name);
                    $subCategoryObj->status = $selectedSubCategory->status;
                    $subCategoryObj->serial_number = $selectedSubCategory->serial_number;
                    $subCategoryObj->save();
                }
                $subcategoryId = $subCategoryObj->id;
            }


            $adContent = UserItemContent::where('item_id', $request->item_id)
                ->where('language_id', $language->id)
                ->first();
            if ($adContent == NULL) {
                $adContent = new UserItemContent();
                $adContent->item_id = $item->id;
                $adContent->user_id = Auth::guard('web')->user()->id;
                $adContent->language_id = $language->id;
            }
            if (
                $language->is_default == 1 ||
                $request->input($code . '_title') ||
                $request->input($code . '_label_id') ||
                $request->input($code . '_summary') ||
                $request->input($code . '_description') ||
                $request->input($code . '_meta_keywords') ||
                $request->input($code . '_meta_description')
            ) {
                $adContent->category_id = $categoryId;
                $adContent->subcategory_id = $subcategoryId;
                $adContent->label_id = $request->input($code . '_label_id');
                $titleInput = $request->input($code . '_title');
                $adContent->title = $titleInput;
                $adContent->slug = !empty($titleInput) ? make_slug($titleInput) : '';
                $adContent->summary = Purifier::clean($request->input($code . '_summary', ''), 'youtube');
                $adContent->description = Purifier::clean($request->input($code . '_description', ''), 'youtube');
                $adContent->meta_keywords = $request->input($code . '_meta_keywords');
                $adContent->meta_description = $request->input($code . '_meta_description');
                $adContent->save();
            }
        }
        Session::flash('success', __('Updated Successfully'));
        return "success";
    }
    public function feature(Request $request)
    {

        $item = UserItem::findOrFail($request->item_id);
        $item->is_feature = $request->is_feature;
        $item->save();

        Session::flash('success', __('Updated Successfully'));
        return back();
    }
    public function specialOffer(Request $request)
    {
        $item = UserItem::findOrFail($request->item_id);
        $item->secial_offer = $request->secial_offer;
        $item->save();
        if ($request->secial_offer == 1) {
            Session::flash('success', 'Item added to Special offer successfully!');
        } else {
            Session::flash('success', 'Item remove from Special offer successfully!');
        }
        return back();
    }


    public function delete(Request $request)
    {
        $item = UserItem::findOrFail($request->item_id);
        if (!empty($item->thumbnail)) {
            $otherCount = UserItem::where('thumbnail', $item->thumbnail)->where('id', '!=', $item->id)->count();
            if ($otherCount == 0 && file_exists(public_path('assets/front/img/user/items/thumbnail/') . $item->thumbnail)) {
                // Keep image on disk so CSV re-import or cloned products can reuse it
            }
        }
        foreach ($item->sliders as $key => $image) {
            $image->delete();
        }
        $item->itemContents()->delete();

        //delete reviews
        $reviews = UserItemReview::where('item_id', $item->id)->get();
        foreach ($reviews as $review) {
            $review->delete();
        }

        //delete product variation
        $product_variations = ProductVariation::where('item_id', $request->item_id)->get();
        foreach ($product_variations as $product_variation) {

            //delete product variation contents
            $product_variation_contents = ProductVariationContent::where('product_variation_id', $product_variation->id)->get();
            foreach ($product_variation_contents as $product_variation_content) {
                $product_variation_content->delete();
            }

            //delete product_variant_options
            $product_variant_options = ProductVariantOption::where('product_variation_id', $product_variation->id)->get();
            foreach ($product_variant_options as $product_variant_option) {
                //delete product_variant_option_contents
                $product_variant_option_contents = ProductVariantOptionContent::where('product_variant_option_id', $product_variant_option->id)->get();
                foreach ($product_variant_option_contents as $product_variant_option_content) {
                    $product_variant_option_content->delete();
                }

                $product_variant_option->delete();
            }

            $product_variation->delete();
        }

        $item->delete();
        @unlink(storage_path('digital_products/') . $item->download_file);
        Session::flash('success', __('Deleted successfully'));
        return back();
    }

    public function bulkDelete(Request $request)
    {
        $ids = $request->ids;
        foreach ($ids as $id) {
            $item = UserItem::where('id', $id)->first();
            if ($item) {
                if (!empty($item->thumbnail)) {
                    $otherCount = UserItem::where('thumbnail', $item->thumbnail)->where('id', '!=', $item->id)->count();
                    if ($otherCount == 0 && file_exists(public_path('assets/front/img/user/items/thumbnail/') . $item->thumbnail)) {
                        // Keep image on disk so CSV re-import or cloned products can reuse it
                    }
                }
                foreach ($item->sliders as $key => $image) {
                    $image->delete();
                }
                $item->itemContents()->delete();


                //delete product variation
                $product_variations = ProductVariation::where('item_id', $id)->get();
                foreach ($product_variations as $product_variation) {

                    //delete product variation contents
                    $product_variation_contents = ProductVariationContent::where('product_variation_id', $product_variation->id)->get();
                    foreach ($product_variation_contents as $product_variation_content) {
                        $product_variation_content->delete();
                    }

                    //delete product_variant_options
                    $product_variant_options = ProductVariantOption::where('product_variation_id', $product_variation->id)->get();
                    foreach ($product_variant_options as $product_variant_option) {
                        //delete product_variant_option_contents
                        $product_variant_option_contents = ProductVariantOptionContent::where('product_variant_option_id', $product_variant_option->id)->get();
                        foreach ($product_variant_option_contents as $product_variant_option_content) {
                            $product_variant_option_content->delete();
                        }

                        $product_variant_option->delete();
                    }

                    $product_variation->delete();
                }

                @unlink(storage_path('digital_products/') . $item->download_file);
                $item->delete();
            }
        }
        Session::flash('success', __('Deleted successfully'));
        return "success";
    }
    public function variants($pid, $lang)
    {
        $variations = UserItemVariation::where('item_content_id', $pid)->where('language_id', $lang)->get();
        $variants = [];
        $i = 0;
        foreach ($variations as $key => $value) {
            $variants[$i] = [
                'name' => str_replace("_", " ", $value->variant_name),
                'uniqid' => uniqid(),
            ];
            $option_names = json_decode($value->option_name);
            $option_prices = json_decode($value->option_price);
            $option_stocks = json_decode($value->option_stock);
            $j = 0;
            foreach ($option_names as $okey => $val) {
                $variants[$i]['options'][$j]['name'] = $val;
                $variants[$i]['options'][$j]['price'] = $option_prices[$okey];
                $variants[$i]['options'][$j]['stock'] = $option_stocks[$okey];
                $j++;
            }
            $i++;
        }
        return response()->json($variants);
    }

    public function variations($id, Request $request)
    {
        $currentLang = Language::where('code', $request->language)->pluck('id')->firstOrFail();
        $current_package = UserPermissionHelper::currentPackagePermission(Auth::guard('web')->user()->id);
        $item_limit = $current_package->product_limit;
        $total_item = UserItem::where('user_id', Auth::guard('web')->user()->id)->count();
        if ($item_limit < $total_item) {
            Session::flash('warning', __('Item limit exceeded'));
            return back();
        }

        $id = (int)$id;
        $data['item_id'] = $id;
        $data['variations'] = ProductVariation::where('item_id', $id)->get();

        $data['title'] = UserItemContent::where([['item_id', $id], ['language_id', $currentLang]])->pluck('title')->first();
        $data['currency'] = UserCurrency::where('user_id', Auth::guard('web')->user()->id)->where('is_default', 1)->first();

        return view('user.item.variation', $data);
    }

    public function getVariation(Request $request)
    {
        $variation_content = VariantContent::where('id', $request->variation_content_id)->select('variant_id')->first();
        $variant_option_contents = VariantOptionContent::where([
            ['variant_id', $variation_content->variant_id],
            ['language_id', $request->language_id],
        ])->get();
        return $variant_option_contents;
    }

    public function variationStore(Request $request)
    {
        // Get the user ID and user languages
        $user_id = Auth::guard('web')->user()->id;

        // Initialize validation rules and messages arrays
        $rules = [];
        $messages = [];

        // Default rules for variations and options
        $rules['unique_id.*'] = 'required';
        $messages['unique_id.*.required'] = __('The variation ID is required');
        $rules["*variation_name.*"] = 'required';
        $rules["*option_name.*"] = 'required';
        $messages["*variation_name.*.required"] = __('The variation name is required.');
        $messages["*option_name.*.required"] = __('The variation name is required.');

        // Rules for price (optional) and stock
        $rules['*_price.*'] = 'nullable|numeric';
        $messages['*_price.*.numeric'] = __('The price must be a number');

        $rules['*_stock.*'] = 'required|numeric';
        $messages['*_stock.*.required'] = __('The stock is required');
        $messages['*_stock.*.numeric'] = __('The stock must be a number');

        // Create validator instance
        $validator = Validator::make($request->all(), $rules, $messages);

        // Check if validation fails
        if ($validator->fails()) {
            return Response::json([
                'errors' => $validator->getMessageBag()->toArray()
            ], 400);
        }

        $user_id = Auth::guard('web')->user()->id;
        $languages = Language::where('user_id', $user_id)->get();
        $item_id = $request->item_id;
        $unique_ids = $request->unique_id;
        if (!is_null($unique_ids)) {
            foreach ($unique_ids as $index => $unique_id) {
                // Create the main variation
                $variation = ProductVariation::firstOrNew(['unique_id' => $unique_id]);
                if (!$variation->exists) {
                    $variation->user_id = $user_id;
                    $variation->item_id = $item_id;
                    $variation->unique_id = $unique_id;
                    $variation->save();
                }

                // Save the variation content for each language
                $variation_name_key = $unique_id . '_variation_name';
                $selected_variation_ids = $request->input($variation_name_key) ?? [];

                // Fetch existing variation content IDs to identify outdated ones
                $existingContentIds = ProductVariationContent::where('product_variation_id', $variation->id)
                    ->where('user_id', $user_id)
                    ->pluck('variation_name')
                    ->toArray();

                // Determine which IDs to delete (those not in the current selection)
                $idsToDelete = array_diff($existingContentIds, $selected_variation_ids);

                // Delete outdated ProductVariationContent records
                ProductVariationContent::where('product_variation_id', $variation->id)
                    ->whereIn('variation_name', $idsToDelete)
                    ->delete();

                $_variant = VariantContent::whereIn('id', $selected_variation_ids)->select('variant_id')->get();

                foreach ($languages as $language) {
                    foreach ($_variant as $variant) {
                        // Check for an existing variation name in the language
                        $variation_name = VariantContent::where([
                            ['variant_id', $variant->variant_id],
                            ['language_id', $language->id],
                        ])->select('id')->first();

                        if ($variation_name) {
                            // Find or create the variation content for this language
                            $variationContent = ProductVariationContent::firstOrNew([
                                'user_id' => $user_id,
                                'product_variation_id' => $variation->id,
                                'language_id' => $language->id,
                                'variation_name' => $variation_name->id,
                            ]);

                            // Update necessary fields
                            $variationContent->item_id = $item_id;
                            $variationContent->save();
                        }
                    }
                }

                // Save the variant options
                $prices = $request->input("{$unique_id}_price") ?? [];
                $stocks = $request->input("{$unique_id}_stock") ?? [];
                $option_ids = $request->input("{$unique_id}_optionid") ?? [];

                foreach ($prices as $option_index => $price) {

                    $stock = $stocks[$option_index] ?? null;
                    $option_id = $option_ids[$option_index] ?? null;
                    $parsedPrice = (isset($price) && is_numeric($price)) ? floatval($price) : 0;
                    $parsedStock = (isset($stock) && is_numeric($stock)) ? intval($stock) : 0;

                    if ($stock !== null || $price !== null) {
                        if ($option_id == 'new') {
                            $variantOption = new ProductVariantOption();
                        } else {
                            $variantOption = ProductVariantOption::where('id', $option_id)->first();
                            // If the $variantOption is still null, create a new instance
                            if (is_null($variantOption)) {
                                $variantOption = new ProductVariantOption();
                            }
                        }
                        $variantOption->product_variation_id = $variation->id;
                        $variantOption->unique_id = $variation->unique_id;
                        $variantOption->user_id = $user_id;
                        $variantOption->item_id = $item_id;
                        $variantOption->price = $parsedPrice;
                        $variantOption->stock = $parsedStock;
                        $variantOption->save();

                        $option_name_key = "{$unique_id}_option_name";
                        $option_name = $request->$option_name_key[$option_index] ?? null;

                        $_variant_options = VariantOptionContent::where('id', $option_name)->select('variant_id', 'index_key')->first();


                        foreach ($languages as $language) {
                            $variation_name = VariantOptionContent::where([['variant_id', $_variant_options->variant_id], ['language_id', $language->id], ['index_key', $_variant_options->index_key]])->select('id', 'language_id', 'option_name')->first();

                            if ($variation_name !== null) {
                                $variantOptionContent = ProductVariantOptionContent::where([['product_variant_option_id', intval($variantOption->id)], ['language_id', $language->id]])->first();

                                if (is_null($variantOptionContent)) {
                                    $variantOptionContent = new ProductVariantOptionContent();
                                }
                                $variantOptionContent->product_variant_option_id = $variantOption->id;
                                $variantOptionContent->user_id = $user_id;
                                $variantOptionContent->item_id = $item_id;
                                $variantOptionContent->language_id = $language->id;
                                $variantOptionContent->option_name = $variation_name->id;
                                $variantOptionContent->save();
                            }
                        }
                    }
                }
            }
            Session::flash('success', __('Created successfully'));
        } else {
            Session::flash('success', __('Updated successfully'));
        }
        return 'success';
    }

    public function variationDelete($id)
    {
        //get_product_variation first
        $product_variation = ProductVariation::where('unique_id', $id)->first();
        if ($product_variation) {
            //get product varition contents
            $product_variation_contents = ProductVariationContent::where('product_variation_id', $id)->get();
            foreach ($product_variation_contents as $item) {
                $item->delete();
            }
            $product_variation->delete();

            //get product variation options
            $product_variation_options = ProductVariantOption::where('unique_id', $id)->get();
            foreach ($product_variation_options as $product_variation_option) {
                //get product_variant_option_contents
                $product_variant_option_contents = ProductVariantOptionContent::where('product_variant_option_id', $product_variation_option->id)->get();
                foreach ($product_variant_option_contents as $product_variant_option_content) {
                    $product_variant_option_content->delete();
                }
                $product_variation_option->delete();
            }

            $count = ProductVariation::where('item_id', $product_variation->item_id)->count();
            if ($count > 0) {
                return 'success';
            } else {
                return 'reload';
            }
        } else {
            return 'error';
        }
    }

    public function variationOptionDelete(Request $request)
    {
        $variant_option = ProductVariantOption::where('id', $request->id)->first();
        if ($variant_option) {
            $option_contents = ProductVariantOptionContent::where('product_variant_option_id', $variant_option->id)->get();
            foreach ($option_contents as $option_content) {
                $option_content->delete();
            }
            $variant_option->delete();
        }
        return 'success';
    }

    public function paymentStatus(Request $request)
    {
        $order = UserOrder::findOrFail($request->order_id);
        $user = User::where('id', $order->user_id)->firstOrFail();

        $dir = public_path('assets/front/invoices/');
        if ($request->payment_status == 'Completed') {
            @unlink($dir . $order->invoice_number);
            $invoice = Common::generateInvoice($order, $user);
        }
        $order->payment_status = $request->payment_status;
        $order->save();

        $be = DB::table('basic_extendeds')
            ->select('is_smtp', 'smtp_host', 'smtp_port', 'encryption', 'smtp_username', 'smtp_password', 'from_mail', 'from_name')
            ->first();;
        $sub = 'Payment Status Updated';

        $to = $order->billing_email;
        $fname = $order->billing_fname;

        if ($be->is_smtp == 1) {
            $mail_body    = 'Hello <strong>' . $fname . '</strong>,<br/>Your payment status is changed to ' . $request->payment_status . '.<br/>Thank you.';

            /******** Send mail to user ********/
            $data = [];
            $data['smtp_status'] = $be->is_smtp;
            $data['smtp_host'] = $be->smtp_host;
            $data['smtp_port'] = $be->smtp_port;
            $data['encryption'] = $be->encryption;
            $data['smtp_username'] = $be->smtp_username;
            $data['smtp_password'] = $be->smtp_password;

            //mail info in array
            $data['from_mail'] = $be->from_mail;
            $data['recipient'] = $to;
            $data['subject'] = $sub;
            $data['body'] = $mail_body;
            if ($request->payment_status == 'Completed') {
                $data['invoice'] = $dir . $invoice;
            }
            BasicMailer::sendMail($data);
        }

        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    public function settings()
    {
        $data['shopsettings'] = UserShopSetting::where('user_id', Auth::guard('web')->user()->id)->first();
        return view('user.item.settings', $data);
    }

    public function updateSettings(Request $request)
    {

        $shopsettings = UserShopSetting::where('user_id', Auth::guard('web')->user()->id)->first();
        if (!$shopsettings) {
            $shopsettings  = new UserShopSetting();
        }
        $shopsettings->user_id = Auth::guard('web')->user()->id;
        $shopsettings->item_rating_system = $request->item_rating_system;
        $shopsettings->disqus_comment_system = $request->has('disqus_comment_system') ? $request->disqus_comment_system : ($shopsettings->disqus_comment_system ?? 0);
        $shopsettings->catalog_mode = $request->catalog_mode;
        $shopsettings->time_format = $request->time_format;
        $user_id = Auth::guard('web')->user()->id;
        $permissions = \App\Http\Helpers\UserPermissionHelper::packagePermission($user_id);
        $permissions = json_decode($permissions, true);
        if (is_array($permissions) && in_array('GST Billing', $permissions)) {
            $shopsettings->tax = $request->tax ? $request->tax : 0.00;
        } else {
            $shopsettings->tax = 0.00;
        }
        $shopsettings->save();

        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    // public function slider(Request $request)
    // {
    //     $filename = null;
    //     $request->validate([
    //         'file' => 'mimes:jpg,jpeg,png|required',
    //     ]);
    //     if ($request->hasFile('file')) {
    //         $filename = Uploader::upload_picture(public_path('assets/front/img/user/items/slider-images'), $request->file('file'));
    //     }
    //     return response()->json(['status' => 'success', 'file_id' => $filename]);
    // }
    public function slider(Request $request)
    {
        $filename = null;

        // file OR image_url
        $validator = Validator::make($request->all(), [
            'file'      => [
                'required_without:image_url',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->hasFile('file')) {
                        $file = $request->file('file');
                        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
                        $ext = strtolower($file->getClientOriginalExtension());
                        if (!in_array($ext, $allowedExts)) {
                            return $fail(__('Only jpeg, png, jpg, webp, gif, svg files are allowed.'));
                        }

                        if ($ext !== 'svg') {
                            $size = @getimagesize($file->getRealPath());
                            if ($size) {
                                $w = $size[0];
                                $h = $size[1];
                                $recW = 500;
                                $recH = 500;
                                if ($w != $recW || $h != $recH) {
                                    $relation = ($w > $recW || $h > $recH) ? 'larger' : 'smaller';
                                    return $fail(__("Image size is :relation than recommended size. Recommended size is :recW x :recH (Uploaded: :w x :h).", [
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
                }
            ],
            'image_url' => [
                'required_without:file',
                'max:2000',
                function ($attribute, $value, $fail) {
                    $val = trim((string) $value);
                    if ($val === '') {
                        return;
                    }

                    $isUrl = filter_var($val, FILTER_VALIDATE_URL) !== false;
                    $isStoragePath = str_starts_with($val, '/storage/');

                    if (!$isUrl && !$isStoragePath) {
                        $fail(__('The image url format is invalid.'));
                    }
                }
            ],
        ], [
            'file.required_without' => __('The file field is required.'),
            'image_url.required_without' => __('The image url field is required.'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $dir = public_path('assets/front/img/user/items/slider-images');
        @mkdir($dir, 0775, true);

        //  Normal Dropzone upload
        if ($request->hasFile('file')) {
            $filename = Uploader::upload_webp($dir, $request->file('file'), uniqid(), null, null, 82);

            return response()->json([
                'status' => 'success',
                'file_id' => $filename,
                'url' => asset('assets/front/img/user/items/slider-images/' . $filename),
            ]);
        }

        //  AI URL upload 
        $url = trim((string) $request->input('image_url'));

        if (str_starts_with($url, '/storage/')) {
            $relative = substr($url, strlen('/storage/'));
            $source = storage_path('app/public/' . $relative);

            if (!file_exists($source)) {
                $source = public_path(ltrim($url, '/'));
            }

            $imgData = @file_get_contents($source);
        } else {
            $imgData = @file_get_contents($url);
        }
        if ($imgData === false) {
            return response()->json([
                'status' => 'error',
                'errors' => ['image_url' => [__('Failed to download image from URL.')]]
            ], 422);
        }

        // detect extension (png/jpg/webp)
        $ext = 'jpg';
        try {
            $mime = null;
            if (class_exists('\finfo')) {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->buffer($imgData);
            }
            if (!$mime && function_exists('getimagesizefromstring')) {
                $sz = @getimagesizefromstring($imgData);
                $mime = $sz['mime'] ?? null;
            }
            if ($mime === 'image/png') $ext = 'png';
            elseif ($mime === 'image/jpeg') $ext = 'jpg';
            elseif ($mime === 'image/webp') $ext = 'webp';
            elseif (!empty($mime) && !in_array($mime, ['image/png', 'image/jpeg', 'image/webp'])) {
                return response()->json([
                    'status' => 'error',
                    'errors' => ['image_url' => [__('Only jpg/jpeg/png/webp images are allowed.')]]
                ], 422);
            }
        } catch (\Throwable $e) {
            $ext = 'jpg';
        }

        $destWebp = $dir . '/' . uniqid() . '.webp';
        $tempSource = tempnam(sys_get_temp_dir(), 'slider_');
        file_put_contents($tempSource, $imgData);
        if (Uploader::convertToWebp($tempSource, $destWebp, null, null, 82)) {
            $filename = basename($destWebp);
            @unlink($tempSource);
        } else {
            @unlink($tempSource);
            $filename = uniqid() . '.' . $ext;
            file_put_contents($dir . '/' . $filename, $imgData);
        }

        return response()->json([
            'status' => 'success',
            'file_id' => $filename,
            'url' => asset('assets/front/img/user/items/slider-images/' . $filename),
        ]);
    }

    public function sliderRemove(Request $request)
    {
        if (file_exists(public_path('assets/front/img/user/items/slider-images/') . $request->value)) {
            @unlink(public_path('assets/front/img/user/items/slider-images/') . $request->value);
            return response()->json(['status' => 200, 'message' => 'success']);
        } else {
            return response()->json(['status' => 404, 'message' => 'error']);
        }
    }

    public function dbSliderRemove(Request $request)
    {
        $img = UserItemImage::findOrFail($request->id);
        $imageCount = UserItemImage::where('item_id', $img->item_id)->count();

        if ($imageCount > 1) {
            @unlink(public_path('assets/front/img/user/items/slider-images/') . $img->image);
            $img->delete();
            return "success";
        } else {
            return response()->json(['status' => 200, 'message' => 'success']);
        }
    }

    public function subcatGetter(Request $request)
    {
        $data['subcategories'] = UserItemSubCategory::where('category_id', $request->category_id)->get();
        return $data;
    }

    public function setFlashSale($id, Request $request)
    {
        $rules = [
            'flash_amount' => $request->status == 1 ? 'required' : '',
            'start_date' => $request->status == 1 ? 'required' : '',
            'start_time' => $request->status == 1 ? 'required' : '',
            'end_date' => $request->status == 1 ? 'required' : '',
            'end_time' => $request->status == 1 ? 'required' : '',
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'errors' => $validator->getMessageBag()->toArray()
            ], 400);
        }

        $item = UserItem::findOrFail($id);
        $item->flash_amount = $request->flash_amount;
        $item->start_date = $request->start_date;
        $item->start_time = $request->start_time;
        $item->end_date = $request->end_date;
        $item->end_time = $request->end_time;
        $item->flash = $request->status;
        $item->save();
        Session::flash('success', __('Updated Successfully'));
        return 'success';
    }

    public function exportCsv(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        $lang = Language::where('code', $request->language)->where('user_id', $userId)->first();
        if (!$lang) {
            $lang = Language::where('user_id', $userId)->where('is_default', 1)->first();
        }
        $langId = $lang ? $lang->id : null;

        $items = UserItem::where('user_items.user_id', $userId)
            ->leftJoin('user_item_contents', function ($join) use ($langId) {
                $join->on('user_items.id', '=', 'user_item_contents.item_id');
                if ($langId) {
                    $join->where('user_item_contents.language_id', '=', $langId);
                }
            })
            ->leftJoin('user_item_categories', function ($join) use ($langId) {
                $join->on('user_item_contents.category_id', '=', 'user_item_categories.id');
            })
            ->leftJoin('user_item_sub_categories', function ($join) use ($langId) {
                $join->on('user_item_contents.subcategory_id', '=', 'user_item_sub_categories.id');
            })
            ->select(
                'user_items.*',
                'user_item_contents.title',
                'user_item_contents.summary',
                'user_item_contents.description',
                'user_item_contents.meta_keywords',
                'user_item_contents.meta_description',
                'user_item_categories.name AS category_name',
                'user_item_sub_categories.name AS subcategory_name'
            )
            ->orderBy('user_items.id', 'DESC')
            ->get();

        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=products_export_" . date('Y_m_d_H_i_s') . ".csv",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($items) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'type',
                'title',
                'category_name',
                'subcategory_name',
                'current_price',
                'previous_price',
                'stock',
                'sku',
                'thumbnail',
                'slider_images',
                'variants',
                'file_type',
                'download_link',
                'status',
                'summary',
                'description',
                'meta_keywords',
                'meta_description'
            ]);

            foreach ($items as $item) {
                $thumbnailUrl = '';
                if (!empty($item->thumbnail)) {
                    if (filter_var($item->thumbnail, FILTER_VALIDATE_URL)) {
                        $thumbnailUrl = $item->thumbnail;
                    } else {
                        $cleanImg = basename(parse_url($item->thumbnail, PHP_URL_PATH));
                        $thumbnailUrl = asset('assets/front/img/user/items/thumbnail/' . $cleanImg);
                    }
                }

                $sliderImagesList = UserItemImage::where('item_id', $item->id)->pluck('image')->map(function ($img) {
                    if (filter_var($img, FILTER_VALIDATE_URL)) {
                        return $img;
                    }
                    $cleanSlider = basename(parse_url($img, PHP_URL_PATH));
                    return asset('assets/front/img/user/items/slider-images/' . $cleanSlider);
                })->toArray();
                $sliderImagesStr = implode(',', $sliderImagesList);

                $variantList = [];
                $pVariations = ProductVariation::where('item_id', $item->id)->get();
                foreach ($pVariations as $pVar) {
                    $varContent = ProductVariationContent::where('product_variation_id', $pVar->id)->first();
                    $varName = 'Variant';
                    if ($varContent) {
                        $vC = VariantContent::where('id', $varContent->variation_name)->pluck('name')->first();
                        if ($vC) $varName = $vC;
                    }
                    $pOptions = ProductVariantOption::where('product_variation_id', $pVar->id)->get();
                    foreach ($pOptions as $pOpt) {
                        $optContent = ProductVariantOptionContent::where('product_variant_option_id', $pOpt->id)->first();
                        $optName = 'Option';
                        if ($optContent) {
                            $vOC = VariantOptionContent::where('id', $optContent->option_name)->first();
                            if ($vOC) {
                                $optName = $vOC->option_name;
                                if (!empty($vOC->color_code) && !str_contains($optName, '#')) {
                                    $optName .= " ({$vOC->color_code})";
                                }
                            }
                        }
                        $variantList[] = "{$varName}:{$optName}={$pOpt->price}:{$pOpt->stock}";
                    }
                }
                $variantsStr = implode(' | ', $variantList);

                fputcsv($file, [
                    $item->type ?? 'physical',
                    $item->title ?? '',
                    $item->category_name ?? '',
                    $item->subcategory_name ?? '',
                    $item->current_price ?? 0,
                    $item->previous_price ?? '',
                    $item->stock ?? 0,
                    $item->sku ?? '',
                    $thumbnailUrl,
                    $sliderImagesStr,
                    $variantsStr,
                    !empty($item->download_link) ? 'link' : (!empty($item->download_file) ? 'upload' : ''),
                    $item->download_link ?? '',
                    $item->status ?? 1,
                    strip_tags($item->summary ?? ''),
                    strip_tags($item->description ?? ''),
                    $item->meta_keywords ?? '',
                    $item->meta_description ?? ''
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function sampleCsv()
    {
        $headers = [
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=sample_products.csv",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'type',
                'title',
                'category_name',
                'subcategory_name',
                'current_price',
                'previous_price',
                'stock',
                'sku',
                'thumbnail',
                'slider_images',
                'variants',
                'file_type',
                'download_link',
                'status',
                'summary',
                'description',
                'meta_keywords',
                'meta_description'
            ]);

            fputcsv($file, [
                'physical',
                'iPhone 16 Pro 256GB',
                'Mobile Phones',
                'Smartphones',
                '999.00',
                '1099.00',
                '50',
                'IPHONE16-256',
                'iphone16.jpg',
                'iphone16.jpg',
                'Color:Red (#ef4444)=999:20 | Color:Green (#16a34a)=1049:15 | Color:Blue (#2563eb)=1099:15 | Size:Small=999:25 | Size:Large=1049:25',
                '',
                '',
                '1',
                'Latest iPhone 16 Pro with Titanium finish and A18 Pro Chip.',
                'Super Retina XDR display with ProMotion technology, advanced camera control button, and all-day battery life.',
                'iphone 16, apple, smartphone, mobile',
                'Buy iPhone 16 Pro online with best prices and fast shipping.'
            ]);

            fputcsv($file, [
                'physical',
                'Kids Cotton Casual T-Shirt',
                'Clothing',
                'Kids Wear',
                '499.00',
                '599.00',
                '40',
                'KID-TSHIRT-01',
                'tshirt.jpg',
                'tshirt1.jpg,tshirt2.jpg',
                'Color:Chocolate Brown (#3d1c02)=499:20 | Color:Navy Blue (#1e3a8a)=499:20 | Size:11 Years=499:20 | Size:13 Years=499:20',
                '',
                '',
                '1',
                'Comfortable soft summer kids casual t-shirt.',
                '100% pure organic cotton fabric, gentle on skin and durable for daily wear.',
                'kids tshirt, cotton tshirt, kids clothing',
                'Order comfortable cotton kids t-shirts online.'
            ]);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

        public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => [
                'required',
                'max:20480',
                function ($attribute, $value, $fail) {
                    if ($value) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (!in_array($ext, ['csv', 'txt'])) {
                            $fail(__('Only CSV files are allowed.'));
                        }
                    }
                }
            ]
        ], [
            'csv_file.required' => __('Please select a CSV file to upload.'),
        ]);

        $userId = Auth::guard('web')->user()->id;
        $csvBatchLimit = UserPermissionHelper::getCsvBatchLimit($userId);
        if ($csvBatchLimit <= 0) {
            $csvBatchLimit = 500;
        }

        $currentPackage = UserPermissionHelper::currentPackagePermission($userId);
        $packageName = $currentPackage ? $currentPackage->title : 'Basic';
        $itemLimit = ($currentPackage && isset($currentPackage->product_limit) && intval($currentPackage->product_limit) > 0)
            ? intval($currentPackage->product_limit)
            : 999999;

        $currentProductCount = UserItem::where('user_id', $userId)->count();

        $file = $request->file('csv_file');
        $filePath = $file->getRealPath();
        $handle = fopen($filePath, 'r');

        if (!$handle) {
            Session::flash('warning', __('Failed to open the uploaded CSV file.'));
            return redirect()->back();
        }

        // Auto-detect CSV delimiter (, or ; or \t)
        $delimiter = ',';
        $firstLine = fgets($handle);
        if ($firstLine !== false) {
            $commaCount = substr_count($firstLine, ',');
            $semiCount  = substr_count($firstLine, ';');
            $tabCount   = substr_count($firstLine, "\t");
            if ($semiCount > $commaCount && $semiCount > $tabCount) {
                $delimiter = ';';
            } elseif ($tabCount > $commaCount && $tabCount > $semiCount) {
                $delimiter = "\t";
            }
        }
        rewind($handle);

        // Read BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $header = fgetcsv($handle, 0, $delimiter);
        if (!$header) {
            fclose($handle);
            Session::flash('warning', __('CSV file is empty or invalid.'));
            return redirect()->back();
        }

        $header = array_map(function ($h) {
            return strtolower(trim(str_replace("\xEF\xBB\xBF", '', $h)));
        }, $header);

        $languages = Language::where('user_id', $userId)->get();
        $userCurrency = UserCurrency::where('is_default', 1)->where('user_id', $userId)->first();
        $currencyId = $userCurrency ? $userCurrency->id : 1;

        $importedCount = 0;
        $skippedLimitCount = 0;
        $skippedBatchLimitCount = 0;
        $skippedDuplicateCount = 0;
        $invalidRowsCount = 0;
        $importedTitles = [];

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            try {
                if (empty(array_filter($row))) {
                    continue;
                }

                if ($importedCount >= $csvBatchLimit) {
                    $skippedBatchLimitCount++;
                    continue;
                }

                if (count($row) < count($header)) {
                    $row = array_pad($row, count($header), '');
                }

                $data = array_combine($header, array_slice($row, 0, count($header)));

                // Map header variations/synonyms
                $mappedData = [];
                foreach ($data as $col => $val) {
                    $colKey = strtolower(trim((string)$col));
                    if (in_array($colKey, ['name', 'product_name', 'product name', 'item_name'])) {
                        $mappedData['title'] = $val;
                    } elseif (in_array($colKey, ['price', 'current price', 'sale_price', 'rate'])) {
                        $mappedData['current_price'] = $val;
                    } elseif (in_array($colKey, ['old_price', 'regular_price', 'original_price', 'previous price'])) {
                        $mappedData['previous_price'] = $val;
                    } elseif (in_array($colKey, ['category', 'cat', 'category name'])) {
                        $mappedData['category_name'] = $val;
                    } elseif (in_array($colKey, ['subcategory', 'sub_category', 'sub category'])) {
                        $mappedData['subcategory_name'] = $val;
                    } elseif (in_array($colKey, ['qty', 'quantity', 'inventory'])) {
                        $mappedData['stock'] = $val;
                    } elseif (in_array($colKey, ['image', 'photo', 'thumb'])) {
                        $mappedData['thumbnail'] = $val;
                    } elseif (in_array($colKey, ['images', 'gallery', 'slider images'])) {
                        $mappedData['slider_images'] = $val;
                    }
                }
                $data = array_merge($data, $mappedData);

                $title = trim($data['title'] ?? '');
                $type = strtolower(trim($data['type'] ?? 'physical'));
                if (!in_array($type, ['physical', 'digital'])) {
                    $type = 'physical';
                }

                // Sanitize prices & numerical inputs
                $rawPrice = isset($data['current_price']) ? trim((string)$data['current_price']) : '';
                $rawPriceClean = preg_replace('/[^\d.]/', '', str_replace(',', '', $rawPrice));
                $currentPrice = floatval($rawPriceClean);

                if (empty($title) || $currentPrice <= 0) {
                    $invalidRowsCount++;
                    continue;
                }

                // Check if product already exists in DB for this user
                $normalizedTitle = strtolower(trim($title));
                $existingContent = UserItemContent::where('user_id', $userId)
                    ->whereRaw('LOWER(TRIM(title)) = ?', [$normalizedTitle])
                    ->first();

                if (in_array($normalizedTitle, $importedTitles)) {
                    $skippedDuplicateCount++;
                    continue;
                }

                // Check product limit BEFORE inserting a new item
                if (!$existingContent && $itemLimit < 999999 && ($currentProductCount + $importedCount) >= $itemLimit) {
                    $skippedLimitCount++;
                    continue;
                }

                $rawPrevPrice = isset($data['previous_price']) ? trim((string)$data['previous_price']) : '';
                $rawPrevClean = preg_replace('/[^\d.]/', '', str_replace(',', '', $rawPrevPrice));
                $previousPrice = !empty($rawPrevClean) ? floatval($rawPrevClean) : null;

                $rawStock = isset($data['stock']) ? trim((string)$data['stock']) : '';
                $rawStockClean = preg_replace('/[^\d]/', '', $rawStock);
                $stock = ($type == 'physical') ? intval($rawStockClean) : 0;

                $sku = trim($data['sku'] ?? '');
                if ($type == 'physical' && empty($sku)) {
                    $sku = 'SKU-' . rand(100000, 999999);
                }

                // Ensure SKU is unique for this user if physical
                if ($type == 'physical') {
                    $skuQuery = UserItem::where('user_id', $userId)->where('sku', $sku);
                    if ($existingContent) {
                        $skuQuery->where('id', '!=', $existingContent->item_id);
                    }
                    if ($skuQuery->exists()) {
                        $sku = 'SKU-' . rand(100000, 999999);
                    }
                }

                $downloadLink = trim($data['download_link'] ?? '');
                $status = isset($data['status']) && $data['status'] !== '' ? intval($data['status']) : 1;

                $categoryName = trim($data['category_name'] ?? '');
                $subcategoryName = trim($data['subcategory_name'] ?? '');

                // Resolve Category
                $categoryUniqueId = null;
                if (!empty($categoryName)) {
                    $cat = UserItemCategory::where('user_id', $userId)->where('name', $categoryName)->first();
                    if ($cat) {
                        $categoryUniqueId = $cat->unique_id;
                    } else {
                        $categoryUniqueId = uniqid();
                        foreach ($languages as $lang) {
                            UserItemCategory::create([
                                'unique_id' => $categoryUniqueId,
                                'name' => $categoryName,
                                'slug' => make_slug($categoryName),
                                'user_id' => $userId,
                                'language_id' => $lang->id,
                                'status' => 1,
                                'is_feature' => 0,
                                'serial_number' => 0
                            ]);
                        }
                    }
                }

                // Resolve Subcategory
                $subcategoryUniqueId = null;
                if (!empty($subcategoryName)) {
                    $subcat = UserItemSubCategory::where('user_id', $userId)->where('name', $subcategoryName)->first();
                    if ($subcat) {
                        $subcategoryUniqueId = $subcat->unique_id;
                    } else if (!empty($categoryUniqueId)) {
                        $subcategoryUniqueId = uniqid();
                        foreach ($languages as $lang) {
                            $catForLang = UserItemCategory::where('user_id', $userId)->where('unique_id', $categoryUniqueId)->where('language_id', $lang->id)->first();
                            UserItemSubCategory::create([
                                'unique_id' => $subcategoryUniqueId,
                                'category_id' => $catForLang ? $catForLang->id : null,
                                'name' => $subcategoryName,
                                'slug' => make_slug($subcategoryName),
                                'user_id' => $userId,
                                'language_id' => $lang->id,
                                'status' => 1
                            ]);
                        }
                    }
                }

                // Thumbnail image processing
                $thumbnailInput = trim($data['thumbnail'] ?? '');
                $sliderImagesInput = trim($data['slider_images'] ?? '');
                $thumbnailName = null;
                $thumbDir = public_path('assets/front/img/user/items/thumbnail/');
                @mkdir($thumbDir, 0775, true);

                if (!empty($thumbnailInput)) {
                    $foundLocal = $this->resolveLocalImage($thumbnailInput, $thumbDir);
                    if ($foundLocal) {
                        $thumbnailName = $foundLocal;
                    } else if (filter_var($thumbnailInput, FILTER_VALIDATE_URL)) {
                        $downloadedName = $this->downloadImageFast($thumbnailInput, $thumbDir, 'webp');
                        $thumbnailName = $downloadedName ? $downloadedName : basename(parse_url($thumbnailInput, PHP_URL_PATH));
                    } else {
                        $thumbnailName = basename(parse_url($thumbnailInput, PHP_URL_PATH));
                    }
                }

                // Fallback: If thumbnail image file does not exist on disk, fallback to first valid slider image
                if (empty($thumbnailName) || !file_exists($thumbDir . $thumbnailName)) {
                    if (!empty($sliderImagesInput)) {
                        $firstSlider = trim(explode(',', $sliderImagesInput)[0]);
                        $foundSliderAsThumb = $this->resolveLocalImage($firstSlider, $thumbDir);
                        if (!$foundSliderAsThumb) {
                            $foundSliderAsThumb = $this->resolveLocalImage($firstSlider, public_path('assets/front/img/user/items/slider-images/'));
                        }
                        if ($foundSliderAsThumb) {
                            $thumbnailName = $foundSliderAsThumb;
                        }
                    }
                }

                // Create or Update UserItem
                if ($existingContent) {
                    $item = UserItem::find($existingContent->item_id);
                    if (!$item) {
                        $item = new UserItem();
                        $item->user_id = $userId;
                    }
                } else {
                    $item = new UserItem();
                    $item->user_id = $userId;
                }

                $item->stock = $stock;
                $item->sku = ($type == 'physical') ? $sku : null;
                if (!empty($thumbnailName)) {
                    $item->thumbnail = $thumbnailName;
                }
                $item->status = $status;
                $item->current_price = $currentPrice;
                $item->previous_price = $previousPrice;
                $item->currency_id = $currencyId;
                $item->type = $type;
                $item->download_link = ($type == 'digital') ? $downloadLink : null;
                $item->save();

                // Slider images processing
                if (!empty($sliderImagesInput)) {
                    $sliderList = array_map('trim', explode(',', $sliderImagesInput));
                    $sliderDir = public_path('assets/front/img/user/items/slider-images/');
                    $thumbDir = public_path('assets/front/img/user/items/thumbnail/');
                    @mkdir($sliderDir, 0775, true);

                    foreach ($sliderList as $sliderImg) {
                        if (empty($sliderImg)) continue;
                        $sliderName = null;

                        $foundInSlider = $this->resolveLocalImage($sliderImg, $sliderDir);
                        if ($foundInSlider) {
                            $sliderName = $foundInSlider;
                        } else {
                            $foundInThumb = $this->resolveLocalImage($sliderImg, $thumbDir);
                            if ($foundInThumb) {
                                @copy($thumbDir . $foundInThumb, $sliderDir . $foundInThumb);
                                $sliderName = $foundInThumb;
                            } else if (filter_var($sliderImg, FILTER_VALIDATE_URL)) {
                                $downloadedName = $this->downloadImageFast($sliderImg, $sliderDir, 'jpg');
                                $sliderName = $downloadedName ? $downloadedName : basename(parse_url($sliderImg, PHP_URL_PATH));
                            } else {
                                $sliderName = basename(parse_url($sliderImg, PHP_URL_PATH));
                            }
                        }

                        if ($sliderName) {
                            $exists = UserItemImage::where('item_id', $item->id)->where('image', $sliderName)->exists();
                            if (!$exists) {
                                UserItemImage::create([
                                    'item_id' => $item->id,
                                    'image' => $sliderName
                                ]);
                            }
                        }
                    }
                }

                // Create or Update UserItemContent for all languages
                foreach ($languages as $lang) {
                    $catId = null;
                    if (!empty($categoryUniqueId)) {
                        $catId = UserItemCategory::where('user_id', $userId)
                            ->where('language_id', $lang->id)
                            ->where('unique_id', $categoryUniqueId)
                            ->pluck('id')->first();
                    }
                    if (!$catId) {
                        $catId = UserItemCategory::where('user_id', $userId)
                            ->where('language_id', $lang->id)
                            ->pluck('id')->first();
                    }

                    $subcatId = null;
                    if (!empty($subcategoryUniqueId)) {
                        $subcatId = UserItemSubCategory::where('user_id', $userId)
                            ->where('language_id', $lang->id)
                            ->where('unique_id', $subcategoryUniqueId)
                            ->pluck('id')->first();
                    }

                    $summary = (string)($data['summary'] ?? '');
                    $description = (string)($data['description'] ?? '');

                    $adContent = UserItemContent::where('item_id', $item->id)
                        ->where('language_id', $lang->id)
                        ->first();
                    if (!$adContent) {
                        $adContent = new UserItemContent();
                        $adContent->item_id = $item->id;
                        $adContent->user_id = $userId;
                        $adContent->language_id = $lang->id;
                    }

                    $adContent->category_id = $catId;
                    $adContent->subcategory_id = $subcatId;
                    $adContent->title = $title;
                    $adContent->slug = make_slug($title);
                    $adContent->summary = class_exists('\Mews\Purifier\Facades\Purifier') ? Purifier::clean($summary, 'youtube') : $summary;
                    $adContent->description = class_exists('\Mews\Purifier\Facades\Purifier') ? Purifier::clean($description, 'youtube') : $description;
                    $adContent->meta_keywords = $data['meta_keywords'] ?? null;
                    $adContent->meta_description = $data['meta_description'] ?? null;
                    $adContent->save();
                }

                // Process product variations from CSV variants column
                $variantsInput = trim($data['variants'] ?? '');
                if (!empty($variantsInput)) {
                    $firstCatId = UserItemCategory::where('user_id', $userId)->where('unique_id', $categoryUniqueId)->pluck('id')->first();
                    $firstSubcatId = UserItemSubCategory::where('user_id', $userId)->where('unique_id', $subcategoryUniqueId)->pluck('id')->first();
                    $this->processProductVariantsCsv($item, $userId, $firstCatId, $firstSubcatId, $languages, $variantsInput);
                }

                $importedTitles[] = $normalizedTitle;
                $importedCount++;

            } catch (\Throwable $rowError) {
                \Log::error('CSV Row import error: ' . $rowError->getMessage(), ['row' => $row]);
                $invalidRowsCount++;
            }
        }

        fclose($handle);

        $msgParts = [];
        if ($importedCount > 0) {
            $msgParts[] = __('Successfully imported :count product(s) from CSV.', ['count' => $importedCount]);
        }
        if ($skippedDuplicateCount > 0) {
            $msgParts[] = __('Skipped :count duplicate product(s) with matching title.', ['count' => $skippedDuplicateCount]);
        }
        if ($skippedBatchLimitCount > 0) {
            $msgParts[] = __('Skipped :count product(s) because your plan (:plan) limit is :limit per CSV.', [
                'count' => $skippedBatchLimitCount,
                'plan' => $packageName,
                'limit' => $csvBatchLimit
            ]);
        } else if ($skippedLimitCount > 0) {
            $msgParts[] = __('Skipped :count product(s) due to package product limit (:limit max).', [
                'count' => $skippedLimitCount,
                'limit' => $itemLimit
            ]);
        }
        if ($invalidRowsCount > 0) {
            $msgParts[] = __('(:count row(s) had invalid price or title and were skipped).', ['count' => $invalidRowsCount]);
        }

        if (empty($msgParts)) {
            Session::flash('warning', __('No valid products were imported from the CSV file.'));
        } else {
            Session::flash($importedCount > 0 ? 'success' : 'warning', implode(' ', $msgParts));
        }

        return redirect()->back();
    }

    private function processProductVariantsCsv($item, $userId, $catId, $subcatId, $languages, $variantsInput)
    {
        $variantItems = array_map('trim', explode('|', $variantsInput));

        $grouped = [];
        foreach ($variantItems as $vStr) {
            if (empty($vStr)) continue;
            if (strpos($vStr, ':') !== false) {
                $price = 0;
                $stock = 0;
                if (strpos($vStr, '=') !== false) {
                    list($varPart, $valPart) = explode('=', $vStr, 2);
                    list($variantName, $optionName) = explode(':', $varPart, 2);

                    if (strpos($valPart, ':') !== false) {
                        list($price, $stock) = explode(':', $valPart, 2);
                    } else {
                        $price = $valPart;
                    }
                } else {
                    list($variantName, $optionName) = explode(':', $vStr, 2);
                }

                $variantName = trim($variantName);
                $optionName  = trim($optionName);
                $price       = floatval(trim($price));
                $stock       = intval(trim($stock));

                if (!empty($variantName) && !empty($optionName)) {
                    $existsInGroup = false;
                    if (isset($grouped[$variantName])) {
                        foreach ($grouped[$variantName] as $gOpt) {
                            if (strtolower(trim($gOpt['option_name'])) === strtolower($optionName)) {
                                $existsInGroup = true;
                                break;
                            }
                        }
                    }
                    if (!$existsInGroup) {
                        $grouped[$variantName][] = [
                            'option_name' => $optionName,
                            'price'       => $price,
                            'stock'       => $stock,
                        ];
                    }
                }
            }
        }

        foreach ($grouped as $variantName => $options) {
            $uniqueId = uniqid();

            // Find or create the master Variant (case-insensitive, user-scoped)
            $variant = Variant::where('user_id', $userId)
                ->whereHas('variantContents', function ($q) use ($variantName) {
                    $q->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($variantName))]);
                })->first();

            if (!$variant) {
                $variant = Variant::create(['user_id' => $userId]);
                foreach ($languages as $lang) {
                    VariantContent::create([
                        'user_id'         => $userId,
                        'variant_id'      => $variant->id,
                        'language_id'     => $lang->id,
                        'name'            => trim($variantName),
                        'category_id'     => null,
                        'sub_category_id' => null,
                    ]);
                }
            }

            // Create the ProductVariation record for this item
            $productVariation = ProductVariation::create([
                'user_id'   => $userId,
                'item_id'   => $item->id,
                'unique_id' => $uniqueId,
            ]);

            // Link ProductVariationContent for every language
            foreach ($languages as $lang) {
                $varContent = VariantContent::where('variant_id', $variant->id)
                    ->where('language_id', $lang->id)
                    ->first();
                if ($varContent) {
                    ProductVariationContent::create([
                        'user_id'              => $userId,
                        'item_id'              => $item->id,
                        'product_variation_id' => $productVariation->id,
                        'language_id'          => $lang->id,
                        'variation_name'       => $varContent->id,
                    ]);
                }
            }

            // Determine a stable global index_key base for new options on this variant
            $existingOptionCount = VariantOption::where('variant_id', $variant->id)->count();

            foreach ($options as $optLocalIndex => $opt) {
                $rawOptName = trim($opt['option_name']);
                $optPrice = floatval($opt['price']);
                $optStock = intval($opt['stock']);
                $globalIndex = $existingOptionCount + $optLocalIndex;

                // Check if option contains a hex code, e.g. "Red (#ef4444)" or "#ef4444"
                $colorCode = null;
                $optName = $rawOptName;
                if (preg_match('/#([a-f0-9]{6}|[a-f0-9]{3})\b/i', $rawOptName, $matches)) {
                    $colorCode = strtolower($matches[0]);
                    $cleanName = trim(preg_replace('/\s*\(?#([a-f0-9]{6}|[a-f0-9]{3})\)?/i', '', $rawOptName));
                    if (!empty($cleanName)) {
                        $optName = $cleanName;
                    }
                } elseif (function_exists('getColorHex')) {
                    $colorCode = getColorHex($rawOptName);
                }

                // Find the master VariantOption by name — scoped to this variant (case-insensitive)
                $masterOptContent = VariantOptionContent::where('variant_id', $variant->id)
                    ->whereRaw('LOWER(TRIM(option_name)) = ?', [strtolower($optName)])
                    ->first();

                $variantOptionId = null;

                if (!$masterOptContent) {
                    // Create the master VariantOption and its contents for all languages
                    $vOptionData = [
                        'user_id'    => $userId,
                        'variant_id' => $variant->id,
                    ];
                    if (!empty($colorCode)) {
                        $vOptionData['color_code'] = $colorCode;
                    }
                    try {
                        $variantOption = VariantOption::create($vOptionData);
                    } catch (\Throwable $e) {
                        unset($vOptionData['color_code']);
                        $variantOption = VariantOption::create($vOptionData);
                    }
                    $variantOptionId = $variantOption->id;

                    foreach ($languages as $lang) {
                        $vOptContentData = [
                            'user_id'           => $userId,
                            'variant_id'        => $variant->id,
                            'variant_option_id' => $variantOptionId,
                            'language_id'       => $lang->id,
                            'option_name'       => $optName,
                            'index_key'         => $globalIndex,
                        ];
                        if (!empty($colorCode)) {
                            $vOptContentData['color_code'] = $colorCode;
                        }
                        try {
                            VariantOptionContent::create($vOptContentData);
                        } catch (\Throwable $e) {
                            unset($vOptContentData['color_code']);
                            VariantOptionContent::create($vOptContentData);
                        }
                    }
                } else {
                    $variantOptionId = $masterOptContent->variant_option_id;
                    if (!empty($colorCode) && empty($masterOptContent->color_code)) {
                        try {
                            $masterOptContent->color_code = $colorCode;
                            $masterOptContent->save();
                        } catch (\Throwable $e) {}
                    }
                }

                // Create the ProductVariantOption (price + stock for this product)
                $pOption = ProductVariantOption::create([
                    'user_id'              => $userId,
                    'item_id'             => $item->id,
                    'product_variation_id' => $productVariation->id,
                    'unique_id'           => $uniqueId,
                    'price'               => $optPrice,
                    'stock'               => $optStock,
                ]);

                // Link ProductVariantOptionContent for every language using
                // the exact VariantOptionContent row for that language + variantOptionId
                foreach ($languages as $lang) {
                    $specificOptContent = VariantOptionContent::where('variant_id', $variant->id)
                        ->where('variant_option_id', $variantOptionId)
                        ->where('language_id', $lang->id)
                        ->first();

                    if ($specificOptContent) {
                        ProductVariantOptionContent::create([
                            'user_id'                  => $userId,
                            'item_id'                 => $item->id,
                            'product_variation_id'    => $productVariation->id,
                            'product_variant_option_id' => $pOption->id,
                            'language_id'             => $lang->id,
                            'option_name'             => $specificOptContent->id,
                        ]);
                    }
                }
            }
        }
    }

    private function downloadImageFast($url, $destinationDir, $defaultExt = 'jpg')
    {
        try {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 4);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
            $imgData = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode == 200 && !empty($imgData)) {
                $parsed = parse_url($url, PHP_URL_PATH);
                $ext = strtolower(pathinfo($parsed, PATHINFO_EXTENSION));
                if (empty($ext) || strlen($ext) > 4) {
                    $ext = $defaultExt;
                }

                $destWebp = $destinationDir . uniqid() . '.webp';
                $tempSource = tempnam(sys_get_temp_dir(), 'dl_');
                file_put_contents($tempSource, $imgData);
                if (Uploader::convertToWebp($tempSource, $destWebp, null, null, 82)) {
                    @unlink($tempSource);
                    return basename($destWebp);
                }
                @unlink($tempSource);

                $filename = uniqid() . '.' . $ext;
                file_put_contents($destinationDir . $filename, $imgData);
                return $filename;
            }
        } catch (\Exception $e) {
            // ignore exception
        }
        return null;
    }

    private function resolveLocalImage($input, $dir)
    {
        if (empty($input)) return null;

        $parsedPath = parse_url($input, PHP_URL_PATH);
        $baseName = basename($parsedPath ? $parsedPath : $input);
        if (empty($baseName)) return null;

        if (file_exists($dir . $baseName)) {
            return $baseName;
        }

        $sanitized = strtolower(preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $baseName));
        if (file_exists($dir . $sanitized)) {
            return $sanitized;
        }

        $info = pathinfo($baseName);
        $ext = strtolower($info['extension'] ?? '');
        $nameOnly = $info['filename'] ?? '';
        $slugified = make_slug($nameOnly) . ($ext ? '.' . $ext : '');
        if (file_exists($dir . $slugified)) {
            return $slugified;
        }

        if (!empty($nameOnly)) {
            $files = glob($dir . '*');
            if ($files) {
                foreach ($files as $file) {
                    $fileNameOnDisk = basename($file);
                    if (strcasecmp($fileNameOnDisk, $baseName) === 0 || strcasecmp(pathinfo($fileNameOnDisk, PATHINFO_FILENAME), $nameOnly) === 0) {
                        return $fileNameOnDisk;
                    }
                }
            }
        }

        return null;
    }

    public function uploadBulkImages(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        $csvBatchLimit = UserPermissionHelper::getCsvBatchLimit($userId);
        if ($csvBatchLimit == 0) {
            return response()->json([
                'status' => 'error',
                'message' => __('Bulk Image Upload is not available on your current plan. Please upgrade to Standard or Premium plan.')
            ], 403);
        }

        if (!$request->hasFile('images')) {
            // Check if PHP discarded uploaded files because upload_max_filesize was exceeded
            if (!empty($_FILES['images']['error'])) {
                $err = is_array($_FILES['images']['error']) ? $_FILES['images']['error'][0] : $_FILES['images']['error'];
                if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                    $serverMax = ini_get('upload_max_filesize');
                    return response()->json([
                        'status' => 'error',
                        'message' => __('Uploaded image exceeds server PHP limit (:max). Please upload a smaller image or increase upload_max_filesize in cPanel MultiPHP INI Editor.', ['max' => $serverMax])
                    ], 422);
                }
            }

            return response()->json([
                'status' => 'error',
                'message' => __('No image files received. Please select images under 15MB.')
            ], 422);
        }

        $request->validate([
            'images' => 'required|array|min:1',
            'images.*' => [
                'required',
                'file',
                function ($attribute, $value, $fail) {
                    $allowedExts = ['jpeg', 'jpg', 'png', 'webp', 'gif', 'svg'];
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, $allowedExts)) {
                        return $fail(__('Only JPG, JPEG, PNG, WEBP, GIF, and SVG images are allowed.'));
                    }
                }
            ]
        ], [
            'images.required' => __('Please select at least one image file to upload.')
        ]);

        // Validate total combined batch upload size <= 15MB (15360 KB)
        $files = $request->file('images');
        $totalBytes = 0;
        foreach ($files as $file) {
            if ($file && $file->isValid()) {
                $totalBytes += $file->getSize();
            }
        }
        $maxBatchBytes = 15 * 1024 * 1024; // 15MB total
        if ($totalBytes > $maxBatchBytes) {
            $totalMb = round($totalBytes / (1024 * 1024), 2);
            return response()->json([
                'status' => 'error',
                'message' => __('Total batch upload size cannot exceed 15MB. Selected total size: :size MB. Unable to upload. Please upload a bunch of images less than 15MB.', ['size' => $totalMb])
            ], 422);
        }

        $thumbDir = public_path('assets/front/img/user/items/thumbnail/');
        $sliderDir = public_path('assets/front/img/user/items/slider-images/');
        @mkdir($thumbDir, 0775, true);
        @mkdir($sliderDir, 0775, true);

        $uploaded = [];

        foreach ($request->file('images') as $file) {
            $originalClientName = $file->getClientOriginalName();
            $rawBase = pathinfo($originalClientName, PATHINFO_FILENAME);
            $cleanBase = strtolower(preg_replace('/[^a-zA-Z0-9_\-]/', '_', $rawBase));
            if (empty($cleanBase)) {
                $cleanBase = 'item_' . uniqid();
            }

            $ext = strtolower($file->getClientOriginalExtension());
            if (in_array($ext, ['svg', 'gif'])) {
                $cleanName = $cleanBase . '.' . $ext;
                $file->move($thumbDir, $cleanName);
            } else {
                $cleanName = Uploader::upload_webp($thumbDir, $file, $cleanBase, null, null, 82);
            }

            // Sync with slider-images so the uploaded image is available for both thumbnail and slider galleries
            if (file_exists($thumbDir . $cleanName)) {
                @copy($thumbDir . $cleanName, $sliderDir . $cleanName);
            }

            $url = asset('assets/front/img/user/items/thumbnail/' . $cleanName);

            $uploaded[] = [
                'filename' => $cleanName,
                'url' => $url
            ];
        }

        return response()->json([
            'status' => 'success',
            'message' => __('Successfully uploaded :count images.', ['count' => count($uploaded)]),
            'images' => $uploaded
        ]);
    }

    public function getBulkImages(Request $request)
    {
        $thumbDir = public_path('assets/front/img/user/items/thumbnail/');
        $files = glob($thumbDir . '*');

        if ($files) {
            usort($files, function ($a, $b) {
                return filemtime($b) - filemtime($a);
            });
        } else {
            $files = [];
        }

        $images = [];
        $count = 0;
        foreach ($files as $filePath) {
            if ($count >= 40) break;
            if (is_file($filePath)) {
                $filename = basename($filePath);
                $images[] = [
                    'filename' => $filename,
                    'url' => asset('assets/front/img/user/items/thumbnail/' . $filename),
                    'time' => date('Y-m-d H:i', filemtime($filePath))
                ];
                $count++;
            }
        }

        return response()->json([
            'status' => 'success',
            'images' => $images
        ]);
    }

    public function deleteBulkImage(Request $request)
    {
        $filename = basename($request->filename);
        if (!empty($filename)) {
            $filePath = public_path('assets/front/img/user/items/thumbnail/' . $filename);
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
            $sliderPath = public_path('assets/front/img/user/items/slider-images/' . $filename);
            if (file_exists($sliderPath)) {
                @unlink($sliderPath);
            }
            return response()->json([
                'status' => 'success',
                'message' => __('Image deleted successfully.')
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => __('Invalid image filename.')
        ], 400);
    }
}
