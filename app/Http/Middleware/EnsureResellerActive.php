<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Unapproved/suspended resellers cannot use customer onboarding or any financial feature. */
class EnsureResellerActive
{
    public function handle(Request $request, Closure $next, string $feature = 'any')
    {
        $reseller = $request->user('reseller')?->reseller;
        if (! $reseller) {
            Auth::guard('reseller')->logout();

            return redirect()->route('reseller.login');
        }
        if (! $reseller->isOperational()) {
            if (in_array($reseller->status, ['rejected', 'terminated'], true)) {
                Auth::guard('reseller')->logout();

                return redirect()->route('reseller.login')->withErrors(['email' => 'This reseller account is not active.']);
            }

            return redirect()->route('reseller.pending');
        }
        if ($feature === 'wallet' && ! $reseller->wallet_enabled) {
            abort(403, 'Wallet purchasing is not enabled for your account.');
        }
        if ($feature === 'commission' && ! $reseller->commission_enabled) {
            abort(403, 'Commission features are not enabled for your account.');
        }

        return $next($request);
    }
}
