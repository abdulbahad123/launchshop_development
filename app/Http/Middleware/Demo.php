<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class Demo
{
    /**
     * Restrict write/CRUD operations for:
     *   1. Global DEMO_MODE=active (env), OR
     *   2. Logged-in demo template accounts (`users.preview_template == 1`) inside /user/*,
     *      leaving real users (`preview_template == 0`) completely unrestricted.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $isWriteMethod = $request->isMethod('POST')
            || $request->isMethod('PUT')
            || $request->isMethod('PATCH')
            || $request->isMethod('DELETE');

        $globalDemo = env('DEMO_MODE') == 'active';

        $webUser = Auth::guard('web')->user();
        $isDemoTemplateUser = $webUser && (int) ($webUser->preview_template ?? 0) === 1;
        $isUserArea = $request->is('user') || $request->is('user/*');

        // Always allow non-CRUD session/UI navigation routes
        if ($request->routeIs(
            'user-logout',
            'user.theme.change',
            'user.rtlcheck',
            'user.rtlcheck2'
        )) {
            return $next($request);
        }

        // Detect GET routes that mutate/delete images, variations, or QR codes
        $pathLower = strtolower((string) $request->path());
        $isDestructiveGet = $request->isMethod('GET') && (
            preg_match('#/(remove-img|remove-image|delete-option|variation/delete|variation/option/delete|qr-code/clear)#', $pathLower)
            || str_contains($pathLower, '/remove-image/')
            || str_contains($pathLower, 'bacground_img_remove')
        );

        $shouldBlock = ($globalDemo && $isWriteMethod)
            || ($isDemoTemplateUser && $isUserArea && ($isWriteMethod || $isDestructiveGet));

        if ($shouldBlock) {
            $message = $isDemoTemplateUser
                ? __('This is a demo template account. Creating, editing, updating, and deleting data are disabled.')
                : __('This is Demo version. You can not change anything.');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'status'  => 'demo_restricted',
                    'error'   => true,
                    'message' => $message,
                ], 403);
            }

            session()->flash('warning', $message);
            return redirect()->back();
        }

        return $next($request);
    }
}
