<?php

namespace App\Http\Controllers\User;

use App\Models\User\UserCurrency;
use Session;
use Validator;
use Illuminate\Http\Request;
use App\Models\User\UserCoupon;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class CouponController extends Controller
{
    public function index(Request $request)
    {
        $user_id = Auth::guard('web')->user()->id;
        $data['default_currency'] = UserCurrency::where([['is_default', 1], ['user_id', $user_id]])->first();
        $data['coupons'] = UserCoupon::where('user_id', $user_id)->orderBy('id', 'DESC')->paginate(10);
        return view('user.item.order.coupons.index', $data);
    }

    public function store(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        
        // Coupon Limit Check
        $current_package = \App\Http\Helpers\UserPermissionHelper::currentPackagePermission($userId);
        if ($current_package) {
            $coupon_limit = $current_package->coupon_limit ?? 999999;
            $count = UserCoupon::where('user_id', $userId)->count();
            if ($coupon_limit != 999999 && $count >= $coupon_limit) {
                return response()->json('downgrade');
            }
        }

        $rules = [
            'name' => 'required',
            'type' => 'required',
            'value' => 'required',
            'minimum_spend' => 'nullable|numeric',
            'start_date' => 'required',
            'end_date' => 'required',
        ];

        $user_coupons = UserCoupon::where('user_id', $userId)->get();
        $rules['code'] = [
            'required',
            function ($attribute, $value, $fail) use ($user_coupons, $request) {
                foreach ($user_coupons as $coupon) {
                    if ($request->code == $coupon->code) {
                        $fail(__('The code has already been taken'));
                        break;
                    }
                }
            }
        ];
        $messages['code.required'] = __('The code field is required');

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $errmsgs = $validator->getMessageBag()->add('error', 'true');
            return response()->json($validator->errors());
        }

        $input = $request->all();
        $user_currency = UserCurrency::where('is_default', 1)->where('user_id', Auth::guard('web')->user()->id)->first();
        $input['currency_id'] = $user_currency->id;
        $input['user_id'] = $userId;
        $input['first_order_only'] = ($request->has('first_order_only') && in_array($request->first_order_only, [1, '1', 'on', 'yes'])) ? 1 : 0;
        
        try {
            if (!Schema::hasColumn('user_coupons', 'badge')) {
                unset($input['badge']);
            }
            if (!Schema::hasColumn('user_coupons', 'description')) {
                unset($input['description']);
            }
            if (!Schema::hasColumn('user_coupons', 'first_order_only')) {
                unset($input['first_order_only']);
            }
        } catch (\Exception $e) {}

        $data = new UserCoupon();
        $data->create($input);
        Session::flash('success', __('Created successfully'));
        return "success";
    }

    public function update(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;
        $rules = [
            'name' => 'required',
            'type' => 'required',
            'value' => 'required',
            'minimum_spend' => 'nullable|numeric',
            'start_date' => 'required',
            'end_date' => 'required',
        ];
        $user_coupons = UserCoupon::where('user_id', $userId)->get();
        $rules['code'] = [
            'required',
            function ($attribute, $value, $fail) use ($user_coupons, $request) {
                foreach ($user_coupons as $coupon) {
                    if (($request->code == $coupon->code) && ($request->coupon_id != $coupon->id)) {
                        $fail(__('The code has already been taken'));
                        break;
                    }
                }
            }
        ];
        $messages['code.required'] = __('The code field is required');
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $validator->getMessageBag()->add('error', 'true');
            return response()->json($validator->errors());
        }
        $input = $request->except('_token', 'coupon_id');
        $input['first_order_only'] = ($request->has('first_order_only') && in_array($request->first_order_only, [1, '1', 'on', 'yes'])) ? 1 : 0;
        
        try {
            if (!Schema::hasColumn('user_coupons', 'badge')) {
                unset($input['badge']);
            }
            if (!Schema::hasColumn('user_coupons', 'description')) {
                unset($input['description']);
            }
            if (!Schema::hasColumn('user_coupons', 'first_order_only')) {
                unset($input['first_order_only']);
            }
        } catch (\Exception $e) {}

        $data = UserCoupon::find($request->coupon_id);
        $data->fill($input)->save();
        Session::flash('success', __('Updated Successfully'));
        return "success";
    }

    public function delete(Request $request)
    {
        $coupon = UserCoupon::find($request->coupon_id);
        $coupon->delete();
        Session::flash('success', __('Deleted successfully'));
        return back();
    }
}
