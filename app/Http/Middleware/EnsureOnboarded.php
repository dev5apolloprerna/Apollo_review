<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Customer\OnboardingController;
use Closure;
use Illuminate\Http\Request;

/**
 * Business panel pages need the first-time setup to be finished. Accounts that already have a live QR
 * (e.g. set up before this check existed, or by a reseller) are marked as set up automatically.
 * Unfinished setups resume at the first incomplete step instead of always starting at step 1.
 * A customer still using the auto-generated password from their reseller must set their own password first.
 */
class EnsureOnboarded
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user('web');
        if ($user?->must_change_password) {
            return redirect()->route('password.first');
        }
        $account = $user?->businessAccount;
        if ($account && ! $account->onboarded_at && $account->campaigns()->where('status', 'active')->exists()) {
            $account->forceFill(['onboarded_at' => now()])->save();
        }
        if ($account && ! $account->onboarded_at && ! $request->routeIs('onboarding.*', 'questionnaire.*', 'questions.*')) {
            return redirect()->route('onboarding.show', OnboardingController::nextStep($account));
        }

        return $next($request);
    }
}
