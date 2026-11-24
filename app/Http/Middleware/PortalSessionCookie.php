<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Session isolation: /admin/* and /reseller/* use their own session cookies (and paths), so a customer session
 * cookie is never even sent to the admin portal and vice versa. Runs before StartSession.
 */
class PortalSessionCookie
{
    public function handle(Request $request, Closure $next)
    {
        $cookies = config('apollo.portal_cookies');
        if ($request->is('admin', 'admin/*')) {
            config(['session.cookie' => $cookies['admin'], 'session.path' => '/admin', 'session.lifetime' => 60, 'session.expire_on_close' => true]);
        } elseif ($request->is('reseller', 'reseller/*')) {
            config(['session.cookie' => $cookies['reseller'], 'session.path' => '/reseller']);
        } else {
            config(['session.cookie' => $cookies['customer']]);
        }

        return $next($request);
    }
}
