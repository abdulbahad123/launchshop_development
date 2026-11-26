<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Auth;

class LoginController extends Controller
{
  public function login()
  {
    return view('admin.login');
  }

  public function authenticate(Request $request)
  {
    $this->validate($request, [
      'username'   => 'required',
      'password' => 'required'
    ]);
    if (Auth::guard('admin')->attempt(['username' => $request->username, 'password' => $request->password])) {
      return redirect()->route('admin.dashboard');
    }
    return redirect()->back()->with('alert', __('Username and password do not match'));
  }

  public function ssoLogin(Request $request)
  {
    $user = $request->query('user');
    $expires = $request->query('expires');
    $nonce = $request->query('nonce');
    $signature = $request->query('signature');

    if (!$user || !$expires || !$nonce || !$signature) {
      return redirect()->route('admin.login')->with('alert', __('Invalid SSO parameters.'));
    }

    if (time() > (int)$expires) {
      return redirect()->route('admin.login')->with('alert', __('SSO link expired. Please click Admin Access again in Super Admin panel.'));
    }

    $secret = (string) env('SSO_SECRET_KEY', '');
    if ($secret === '') {
      return redirect()->route('admin.login')->with('alert', __('SSO is not configured on this server.'));
    }

    $expectedSignature = hash_hmac('sha256', "{$user}|{$expires}|{$nonce}", $secret);

    if (!hash_equals($expectedSignature, (string) $signature)) {
      return redirect()->route('admin.login')->with('alert', __('SSO signature verification failed.'));
    }

    $nonceCacheKey = 'admin_sso_nonce_' . hash('sha256', (string) $nonce);
    $ttl = max(60, (int) $expires - time());
    if (!\Illuminate\Support\Facades\Cache::add($nonceCacheKey, true, $ttl)) {
      return redirect()->route('admin.login')->with('alert', __('SSO link has already been used.'));
    }

    $admin = \App\Models\Admin::where('username', $user)->orWhere('email', $user)->first();

    if (!$admin) {
      return redirect()->route('admin.login')->with('alert', __('Admin user not found in database.'));
    }

    Auth::guard('admin')->login($admin);
    $request->session()->regenerate();

    return redirect('/X9_AdMiN-Portal_V7/dashboard');
  }

  public function logout()
  {
    Auth::guard('admin')->logout();
    return redirect()->route('admin.login');
  }
}
