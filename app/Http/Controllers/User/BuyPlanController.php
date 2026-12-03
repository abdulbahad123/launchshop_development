<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Helpers\UserPermissionHelper;
use App\Models\Language;
use App\Models\Membership;
use App\Models\OfflineGateway;
use App\Models\Package;
use App\Models\PaymentGateway;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Session;

class BuyPlanController extends Controller
{
    public function index()
    {
        $user_id = Auth::guard('web')->user()->id;
        if (session()->has('lang')) {
            $currentLang = Language::where('code', session()->get('lang'))->first();
        } else {
            $currentLang = Language::where('is_default', 1)->first();
        }
        $data['bex'] = $currentLang->basic_extended;
        $data['allPfeatures'] = json_decode($data['bex']->package_features, true) ?: [];
        Package::ensureRenewalPricingSchema();
        $data['packages'] = Package::where('status', '1')->get();

        $nextPackageCount = Membership::query()->where([
            ['user_id', $user_id],
            ['expire_date', '>=', Carbon::now()->toDateString()]
        ])->whereYear('start_date', '<>', '9999')->where('status', '<>', 2)->count();
        //current package
        $data['current_membership'] = Membership::query()->where([
            ['user_id', $user_id],
            ['start_date', '<=', Carbon::now()->toDateString()],
            ['expire_date', '>=', Carbon::now()->toDateString()]
        ])->where('status', 1)->whereYear('start_date', '<>', '9999')->first();
        if ($data['current_membership']) {
            $countCurrMem = Membership::query()->where([
                ['user_id', $user_id],
                ['start_date', '<=', Carbon::now()->toDateString()],
                ['expire_date', '>=', Carbon::now()->toDateString()]
            ])->where('status', 1)->whereYear('start_date', '<>', '9999')->count();
            if ($countCurrMem > 1) {
                $data['next_membership'] = Membership::query()->where([
                    ['user_id', $user_id],
                    ['start_date', '<=', Carbon::now()->toDateString()],
                    ['expire_date', '>=', Carbon::now()->toDateString()]
                ])->where('status', '<>', 2)->whereYear('start_date', '<>', '9999')->orderBy('id', 'DESC')->first();
            } else {
                $data['next_membership'] = Membership::query()->where([
                    ['user_id', $user_id],
                    ['start_date', '>', $data['current_membership']->expire_date]
                ])->whereYear('start_date', '<>', '9999')->where('status', '<>', 2)->first();
            }
            $data['next_package'] = $data['next_membership'] ? Package::query()->where('id', $data['next_membership']->package_id)->first() : null;
        }
        
        $data['current_package'] = $data['current_membership'] ? Package::query()->where('id', $data['current_membership']->package_id)->first() : null;
        if (Auth::guard('web')->user()->preview_template == 1) {
            $premiumPackage = Package::where('title', 'LIKE', '%Premium%')->first()
                ?? Package::orderBy('id', 'DESC')->first();
            if ($premiumPackage) {
                $data['current_package'] = $premiumPackage;
            }
        }
        $data['package_count'] = $nextPackageCount;

        return view('user.buy_plan.index', $data);
    }

    public function checkout($package_id)
    {
        $user_id = Auth::guard('web')->user()->id;

        $targetPackage = Package::find($package_id);
        if ($targetPackage && (stripos($targetPackage->title, 'basic') !== false || stripos($targetPackage->title, 'welcome') !== false)) {
            $hasUsedWelcome = Membership::where('user_id', $user_id)
                ->where(function($q) use ($targetPackage) {
                    $q->where('package_id', $targetPackage->id)
                      ->orWhereHas('package', function($pq) {
                          $pq->where('title', 'LIKE', '%basic%')->orWhere('title', 'LIKE', '%welcome%');
                      });
                })->exists();
            if ($hasUsedWelcome) {
                Session::flash('warning', __('The Welcome Plan is for one-time evaluation only. Please upgrade to Standard or Premium to continue.'));
                return redirect()->route('user.plan.extend.index');
            }
        }

        $packageCount = Membership::query()->where([
            ['user_id', $user_id],
            ['expire_date', '>=', Carbon::now()->toDateString()]
        ])->whereYear('start_date', '<>', '9999')->where('status', '<>', 2)->count();

        $hasPendingMemb = UserPermissionHelper::hasPendingMembership($user_id);


        if ($hasPendingMemb) {
            Session::flash('warning', __('You already have a pending membership request'));
            return back();
        }
        if ($packageCount >= 2) {
            Session::flash('warning', __('You have another package to activate after the current package expires. You cannot purchase or extend any package until the next package is activated'));
            return back();
        }

        if (session()->has('lang')) {
            $currentLang = Language::where('code', session()
                ->get('lang'))
                ->first();
        } else {
            $currentLang = Language::where('is_default', 1)
                ->first();
        }
        $be = $currentLang->basic_extended;
        $online = PaymentGateway::query()->where('status', 1)->get()->filter(function($gateway) {
            return strtolower($gateway->name) !== 'upi' && strtolower($gateway->keyword ?? '') !== 'upi';
        });

        // Ensure Razorpay is present if configured or active
        $razorpayGateway = PaymentGateway::where('keyword', 'razorpay')->first();
        if ($razorpayGateway && ($razorpayGateway->status == 1 || !empty(json_decode($razorpayGateway->information, true)['key']))) {
            if (!$online->contains('keyword', 'razorpay') && !$online->contains('name', 'Razorpay')) {
                $online->push($razorpayGateway);
            }
        }

        $offline = OfflineGateway::where('status', 1)->get();
        if ($offline->isEmpty()) {
            $offline = OfflineGateway::all();
        }
        $data['offline'] = $offline;
        $data['payment_methods'] = $online->toBase()->merge($offline->toBase())->unique(function ($item) {
            return strtolower($item->keyword ?? $item->name);
        });
        Package::ensureRenewalPricingSchema();
        $data['checkout_package'] = Package::query()->findOrFail($package_id);
        $data['membership'] = Membership::query()->where([
            ['user_id', $user_id],
            ['expire_date', '>=', \Carbon\Carbon::now()->format('Y-m-d')]
        ])->where('status', '<>', 2)->whereYear('start_date', '<>', '9999')
            ->latest()
            ->first();
        $data['previousPackage'] = null;
        if (!is_null($data['membership'])) {
            $data['previousPackage'] = Package::query()
                ->where('id', $data['membership']->package_id)
                ->first();
        }

        // Resolve 1st-year vs returning renewal price and any prorated yearly upgrade discount
        $pricing = Package::resolveCheckoutPricingForUser(
            $data['checkout_package'],
            (int) $user_id,
            $data['membership'],
            $data['previousPackage']
        );
        $data['is_renewal'] = $pricing['is_renewal'];
        $data['first_year_price'] = $pricing['first_year_price'];
        $data['renewal_price'] = $pricing['renewal_price'];
        $data['base_price'] = $pricing['base_price'];
        $data['discount'] = $pricing['discount'];
        $data['final_price'] = $pricing['final_price'];

        $data['bex'] = $be;
        return view('user.buy_plan.checkout', $data);
    }
}
