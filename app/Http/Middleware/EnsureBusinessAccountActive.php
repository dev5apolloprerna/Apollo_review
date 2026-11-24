<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureBusinessAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $account = $request->user('web')?->businessAccount;
        if (! $account || ! in_array($account->status, ['active', 'deletion_requested'], true)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return redirect()->route('login')->withErrors(['email' => 'This account is suspended. Please contact support.']);
        }

        return $next($request);
    }
}
