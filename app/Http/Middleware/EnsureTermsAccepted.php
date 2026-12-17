<?php

namespace App\Http\Middleware;

use App\Services\PolicyService;
use Closure;
use Illuminate\Http\Request;

/**
 * Every business account must have accepted the Terms & Conditions (with IP + date/time recorded) before using
 * the panel. Accounts created before this check existed, or created by someone else, are asked once.
 * Customers on a reseller's temporary password accept the terms on the "set your password" page instead.
 *
 * EnsureTermsAccepted:reseller does the same for the reseller portal, and asks again when Admin publishes a new
 * version of a required policy with "requires re-acceptance".
 */
class EnsureTermsAccepted
{
    public function __construct(private PolicyService $policies) {}

    public function handle(Request $request, Closure $next, string $portal = 'customer')
    {
        if ($portal === 'reseller') {
            return $this->reseller($request, $next);
        }
        $user = $request->user('web');
        if (! $user || $user->terms_accepted_at || $user->must_change_password
            || $request->routeIs('terms.show', 'terms.accept', 'password.first', 'password.first.update', 'logout')) {
            return $next($request);
        }

        return $this->ask($request, 'terms.show');
    }

    private function reseller(Request $request, Closure $next)
    {
        $user = $request->user('reseller');
        if ($user->terms_accepted_at && $this->policies->pendingReacceptance('reseller', $user->id, 'reseller_signup')->isEmpty()) {
            return $next($request);
        }

        return $this->ask($request, 'reseller.terms.show');
    }

    private function ask(Request $request, string $route)
    {
        if ($request->expectsJson()) {
            abort(403, 'Please accept the Terms & Conditions first.');
        }
        if ($request->isMethod('GET')) {
            session()->put('url.intended', $request->fullUrl());
        }

        return redirect()->route($route);
    }
}
