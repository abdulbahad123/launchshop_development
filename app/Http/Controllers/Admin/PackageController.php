<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Package\PackageStoreRequest;
use App\Http\Requests\Package\PackageUpdateRequest;
use App\Models\BasicExtended;
use App\Models\Language;
use App\Models\Package;
use App\Models\PackageFeature;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class PackageController extends Controller
{
    public function settings()
    {
        $data['abe'] = BasicExtended::first();
        return view('admin.packages.settings', $data);
    }

    public function updateSettings(Request $request)
    {
        $request->validate(['expiration_reminder' => 'required']);
        $be = BasicExtended::first();
        $be->expiration_reminder = $request->expiration_reminder;
        $be->save();

        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    public function customPackage()
    {
        $data['customPackage'] = \App\Models\CustomPackageSetting::getSettings();
        return view('admin.packages.custom', $data);
    }

    public function updateCustomPackage(Request $request)
    {
        $setting = \App\Models\CustomPackageSetting::getSettings();
        $setting->update([
            'enterprise_status' => $request->has('enterprise_status') ? 1 : 0,
            'enterprise_title' => $request->enterprise_title,
            'enterprise_subtitle' => $request->enterprise_subtitle,
            'enterprise_price' => $request->enterprise_price,
            'enterprise_billing_note' => $request->enterprise_billing_note,
            'enterprise_features' => $request->enterprise_features,
            'enterprise_button_text' => $request->enterprise_button_text,
            'enterprise_button_url' => $request->enterprise_button_url,
            'enterprise_whatsapp_number' => $request->enterprise_whatsapp_number,
            'enterprise_whatsapp_message' => $request->enterprise_whatsapp_message,
            'enterprise_badge_text' => $request->enterprise_badge_text,
            'enterprise_trust_text' => $request->enterprise_trust_text,
            'standard_badge_text' => $request->standard_badge_text,
            'standard_trust_text' => $request->standard_trust_text,
            'premium_badge_text' => $request->premium_badge_text,
            'premium_trust_text' => $request->premium_trust_text,
            'trust_guarantee_title' => $request->trust_guarantee_title,
            'trust_guarantee_subtext' => $request->trust_guarantee_subtext,
            'trust_billing_title' => $request->trust_billing_title,
            'trust_billing_subtext' => $request->trust_billing_subtext,
            'trust_security_title' => $request->trust_security_title,
            'trust_security_subtext' => $request->trust_security_subtext,
            'most_popular_status' => $request->has('most_popular_status') ? 1 : 0,
            'most_popular_title' => $request->most_popular_title,
            'most_popular_desc' => $request->most_popular_desc,
            'most_people_choice_status' => $request->has('most_people_choice_status') ? 1 : 0,
            'most_people_choice_title' => $request->most_people_choice_title,
            'most_people_choice_desc' => $request->most_people_choice_desc,
        ]);

        Session::flash('success', __('Custom Package Settings Updated Successfully'));
        return back();
    }
    public function features()
    {
        if (Schema::hasTable('package_features')) {
            $data['features'] = PackageFeature::orderBy('serial_number', 'asc')->get();
        } else {
            $data['features'] = collect();
        }

        return view('admin.packages.features', $data);
    }

    public function storeFeature(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:standard,limit,custom',
            'keyword' => 'nullable|string|max:255',
            'limit_key' => 'nullable|string|max:255',
        ]);

        $maxSerial = PackageFeature::max('serial_number') ?? 0;
        
        PackageFeature::create([
            'name' => $request->name,
            'type' => $request->type,
            'keyword' => $request->keyword,
            'limit_key' => $request->limit_key,
            'serial_number' => $maxSerial + 10,
        ]);

        Session::flash('success', __('Feature Created Successfully'));
        return back();
    }

    public function updateFeature(Request $request)
    {
        $request->validate([
            'feature_id' => 'required|integer',
            'name' => 'required|string|max:255',
            'type' => 'required|in:standard,limit,custom',
            'keyword' => 'nullable|string|max:255',
            'limit_key' => 'nullable|string|max:255',
            'serial_number' => 'required|integer',
        ]);

        $feature = PackageFeature::findOrFail($request->feature_id);
        $feature->update([
            'name' => $request->name,
            'type' => $request->type,
            'keyword' => $request->keyword,
            'limit_key' => $request->limit_key,
            'serial_number' => $request->serial_number,
        ]);

        Session::flash('success', __('Feature Updated Successfully'));
        return back();
    }

    public function deleteFeature(Request $request)
    {
        $request->validate([
            'feature_id' => 'required|integer',
        ]);

        $feature = PackageFeature::findOrFail($request->feature_id);
        if ($feature->type !== 'custom') {
            Session::flash('warning', __('Only custom features can be deleted.'));
            return back();
        }
        $feature->delete();

        Session::flash('success', __('Feature Deleted Successfully'));
        return back();
    }

    public function reorderFeatures(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer',
        ]);

        foreach ($request->ids as $index => $id) {
            PackageFeature::where('id', $id)->update([
                'serial_number' => ($index + 1) * 10
            ]);
        }

        return response()->json(['status' => 'success', 'message' => __('Order updated successfully')]);
    }

    /**
     * Display a listing of the resource.
     *
     *
     */
    public function index(Request $request)
    {
        Package::ensureRenewalPricingSchema();
        if (session()->has('lang')) {
            $currentLang = Language::where('code', session()->get('lang'))->first();
        } else {
            $currentLang = Language::where('is_default', 1)->first();
        }
        $search = $request->search;
        $data['bex'] = $currentLang->basic_extended;
        $data['packages'] = Package::query()->when($search, function ($query, $search) {
            return $query->where('title', 'like', '%' . $search . '%');
        })->orderBy('created_at', 'DESC')->get();

        return view('admin.packages.index', $data);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     *
     */
    public function store(PackageStoreRequest $request)
    {
        try {
            Package::ensureRenewalPricingSchema();
            $renewalPrice = ($request->filled('renewal_price') && is_numeric($request->renewal_price))
                ? round((float) $request->renewal_price, 2)
                : null;
            $request->merge([
                'is_trial' => 0,
                'trial_days' => 0,
                'renewal_price' => $renewalPrice,
            ]);
            if (!isset($request->featured)) $request["featured"] = "0";
            $featureList = is_array($request->features) ? $request->features : [];
            $hasAiFeature = in_array('AI Content & Image Generator', $featureList, true);
            if (!$hasAiFeature) {
                $request->merge([
                    'ai_engine' => null,
                    'ai_token_limit' => 0,
                    'ai_image_limit' => 0,
                ]);
            }
            $features = json_encode($request->features);
            return DB::transaction(function () use ($request, $features) {
                Package::create($request->except('features', 'is_trial', 'trial_days') + [
                    'slug' => make_slug($request->title),
                    'features' => $features,
                    'is_trial' => 0,
                    'trial_days' => 0,
                ]);
                Session::flash('success', __("Created Successfully"));
                return "success";
            });
        } catch (\Throwable $e) {
            return $e;
        }
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return
     */
    public function edit($id)
    {
        try {
            Package::ensureRenewalPricingSchema();
            if (session()->has('lang')) {
                $currentLang = Language::where('code', session()->get('lang'))->first();
            } else {
                $currentLang = Language::where('is_default', 1)->first();
            }
            $data['bex'] = $currentLang->basic_extended;
            $data['package'] = Package::query()->findOrFail($id);

            return view("admin.packages.edit", $data);
        } catch (ModelNotFoundException $e) {
            return $e;
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     *
     */
    public function update(PackageUpdateRequest $request)
    {
        try {
            Package::ensureRenewalPricingSchema();
            $renewalPrice = ($request->filled('renewal_price') && is_numeric($request->renewal_price))
                ? round((float) $request->renewal_price, 2)
                : null;
            $request->merge([
                'is_trial' => 0,
                'trial_days' => 0,
                'renewal_price' => $renewalPrice,
            ]);
            if (!isset($request->featured)) $request["featured"] = "0";
            $featureList = is_array($request->features) ? $request->features : [];
            $hasAiFeature = in_array('AI Content & Image Generator', $featureList, true);
            if (!$hasAiFeature) {
                $request->merge([
                    'ai_engine' => null,
                    'ai_token_limit' => 0,
                    'ai_image_limit' => 0,
                ]);
            }
            $features = json_encode($request->features);
            return DB::transaction(function () use ($request, $features) {
                Package::query()->findOrFail($request->package_id)
                    ->update($request->except('features', 'is_trial', 'trial_days') + [
                        'slug' => make_slug($request->title),
                        'features' => $features,
                        'is_trial' => 0,
                        'trial_days' => 0,
                    ]);
                Session::flash('success', __('Updated Successfully'));
                return "success";
            });
        } catch (\Throwable $e) {
            return $e;
        }
    }

    public function delete(Request $request)
    {
        try {
            return DB::transaction(function () use ($request) {
                $package = Package::query()->findOrFail($request->package_id);
                if ($package->memberships()->count() > 0) {
                    foreach ($package->memberships as $key => $membership) {
                        @unlink(public_path('assets/front/img/membership/receipt/') . $membership->receipt);
                        $membership->delete();
                    }
                }
                $package->delete();
                Session::flash('success', __('Deleted Successfully'));
                return back();
            });
        } catch (\Throwable $e) {
            return $e;
        }
    }

    public function bulkDelete(Request $request)
    {
        try {
            return DB::transaction(function () use ($request) {
                $ids = $request->ids;
                foreach ($ids as $id) {
                    $package = Package::query()->findOrFail($id);
                    if ($package->memberships()->count() > 0) {
                        foreach ($package->memberships as $key => $membership) {
                            @unlink(public_path('assets/front/img/membership/receipt/') . $membership->receipt);
                            $membership->delete();
                        }
                    }
                    $package->delete();
                }
                Session::flash('success', __('Deleted Successfully'));
                return "success";
            });
        } catch (\Throwable $e) {
            return $e;
        }
    }
}
