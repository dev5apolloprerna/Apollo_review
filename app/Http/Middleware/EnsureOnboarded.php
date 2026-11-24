<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureOnboarded
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user('web')?->businessAccount?->onboarded_at && ! $request->routeIs('onboarding.*', 'questionnaire.*', 'questions.*')) {
            return redirect()->route('onboarding.show', 1);
        }

        return $next($request);
    }
}
