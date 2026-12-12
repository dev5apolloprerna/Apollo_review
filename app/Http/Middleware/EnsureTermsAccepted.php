<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Every business account must have accepted the Terms & Conditions (with IP + date/time recorded) before using
 * the panel. Accounts created before this check existed, or created by someone else, are asked once.
 * Customers on a reseller's temporary password accept the terms on the "set your password" page instead.
 */
class EnsureTermsAccepted
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('web');
        if (! $user || $user->terms_accepted_at || $user->must_change_password
            || $request->routeIs('terms.show', 'terms.accept', 'password.first', 'password.first.update', 'logout')) {
            return $next($request);
        }
        if ($request->expectsJson()) {
            abort(403, 'Please accept the Terms & Conditions first.');
        }
        if ($request->isMethod('GET')) {
            session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route('terms.show');
    }
}
