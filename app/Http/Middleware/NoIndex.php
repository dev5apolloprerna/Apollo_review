<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Dashboards, invoices, exports and feedback pages must never be indexed or cached by shared caches. */
class NoIndex
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
