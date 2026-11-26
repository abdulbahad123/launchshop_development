<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Helpers\BasicMailer;
use App\Http\Helpers\Common;
use App\Models\BasicExtended as AdminBasicExtended;
use App\Models\User\BasicSetting;
use App\Models\User\UserNewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Session;

class SubscriberController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::guard('web')->user()->id;

        // Auto-sync buyers from past orders into subscriber list
        try {
            $pastBuyers = \App\Models\User\UserOrder::where('user_id', $userId)
                ->whereNotNull('billing_email')
                ->where('billing_email', '!=', '')
                ->select('billing_email', 'billing_number')
                ->distinct()
                ->get();

            $hasPhoneCol = \Illuminate\Support\Facades\Schema::hasColumn('user_newsletter_subscribers', 'phone');

            foreach ($pastBuyers as $buyer) {
                $bEmail = trim($buyer->billing_email);
                if (!empty($bEmail) && filter_var($bEmail, FILTER_VALIDATE_EMAIL)) {
                    $subData = [
                        'user_id' => $userId,
                        'email' => $bEmail,
                    ];
                    if ($hasPhoneCol) {
                        $subData['phone'] = !empty($buyer->billing_number) ? $buyer->billing_number : null;
                    }
                    UserNewsletterSubscriber::firstOrCreate(
                        ['user_id' => $userId, 'email' => $bEmail],
                        $subData
                    );
                }
            }
        } catch (\Exception $e) {
            \Log::warning('Subscriber index sync warning: ' . $e->getMessage());
        }

        $term = $request->term;
        $hasPhone = \Illuminate\Support\Facades\Schema::hasColumn('user_newsletter_subscribers', 'phone');

        $data['subscs'] = UserNewsletterSubscriber::where('user_id', $userId)
            ->when($term, function ($query, $term) use ($hasPhone) {
                return $query->where(function ($q) use ($term, $hasPhone) {
                    $q->where('email', 'LIKE', '%' . $term . '%');
                    if ($hasPhone) {
                        $q->orWhere('phone', 'LIKE', '%' . $term . '%');
                    }
                });
            })->orderBy('id', 'DESC')->paginate(10);

        return view('user.subscribers.index', $data);
    }

    //Usersubscribe

    public function Usersubscribe(Request $request, $domain = null)
    {
        $user = app()->bound('user') ? app('user') : getUser();
        $keywords = Common::get_keywords();
        if ($user) {
            $user_id = $user->id;
        } else {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'error' => ['email' => [__('Something went wrong')]]
                ], 400);
            }
            return back()->with('error', __('Something went wrong'));
        }

        $email = trim((string) $request->input('email'));
        $request->merge(['email' => $email]);

        $rules = [
            'email' => [
                'required',
                'email',
                function ($attribute, $value, $fail) use ($user_id) {
                    $subcriber = UserNewsletterSubscriber::where([['user_id', $user_id], ['email', $value]])->count();
                    if ($subcriber > 0) {
                        return $fail(__('The email address has already been taken'));
                    }
                }
            ]
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['error' => $validator->getMessageBag()], 400);
            }
            return back()->withErrors($validator)->withInput();
        }
        $subsc = new UserNewsletterSubscriber();
        $subsc->email = $email;
        $subsc->user_id = $user_id;
        $subsc->save();

        $successMsg = $keywords['You have successfully subscribed to our newsletter'] ?? __('You have successfully subscribed to our newsletter');
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $successMsg
            ], 200);
        }
        return back()->with('success', $successMsg);
    }

    public function mailsubscriber()
    {
        return view('user.subscribers.mail');
    }

    public function getMailInformation()
    {
        $data['info'] = BasicSetting::where('user_id', Auth::guard('web')->user()->id)->select('email', 'from_name')->first();
        return view('user.subscribers.mail-information', $data);
    }

    public function storeMailInformation(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'from_name' => 'required'
        ], [
            'email.required' => __('The email field is required'),
            'from_name.required' => __('The from name field is required')
        ]);
        $info = \App\Models\User\BasicSetting::where('user_id', Auth::guard('web')->user()->id)->first();
        $info->email = $request->email;
        $info->from_name = $request->from_name;
        $info->save();
        Session::flash('success', __('Updated Successfully'));
        return back();
    }

    public function subscsendmail(Request $request)
    {
        $request->validate([
            'subject' => 'required',
            'message' => 'required'
        ]);

        $sub = $request->subject;
        $msg = $request->message;

        $subscs = UserNewsletterSubscriber::all();
        $be = AdminBasicExtended::first();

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

        $data['subject'] = $sub;
        $data['body'] = $msg;

        foreach ($subscs as $key => $subsc) {
            $data['recipient'] = $subsc->email;
            BasicMailer::sendMail($data);
        }
        Session::flash('success', __('The mail has been sent successfully'));
        return back();
    }


    public function delete(Request $request)
    {
        UserNewsletterSubscriber::where('id', $request->subscriber_id)
            ->where('user_id', Auth::guard('web')->user()->id)
            ->firstOrFail()
            ->delete();
        Session::flash('success', __('Deleted successfully'));
        return back();
    }

    public function bulkDelete(Request $request)
    {
        $ids = (array) $request->ids;
        $userId = Auth::guard('web')->user()->id;
        foreach ($ids as $id) {
            UserNewsletterSubscriber::where('id', $id)->where('user_id', $userId)->firstOrFail()->delete();
        }
        Session::flash('success', __('Deleted successfully'));
        return "success";
    }
}
