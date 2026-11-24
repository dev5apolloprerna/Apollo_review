<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;

/**
 * When admin 2FA is required (setting admin.require_2fa, default on), an admin must enrol and pass a TOTP
 * challenge in every session before reaching any admin page.
 */
class AdminTwoFactor
{
    public function handle(Request $request, Closure $next)
    {
        $admin = $request->user('admin');
        if (! Setting::bool('admin.require_2fa', true) && ! $admin->two_factor_confirmed_at) {
            return $next($request);
        }
        if (! $admin->two_factor_confirmed_at) {
            return $request->routeIs('admin.2fa.*') ? $next($request) : redirect()->route('admin.2fa.setup');
        }
        if (! $request->session()->get('admin_2fa_passed')) {
            return $request->routeIs('admin.2fa.*') ? $next($request) : redirect()->route('admin.2fa.challenge');
        }

        return $next($request);
    }
}
