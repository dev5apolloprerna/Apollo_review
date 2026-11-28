<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Session isolation: /admin/* and /reseller/* use their own session cookies (and paths), so a customer session
 * cookie is never even sent to the admin portal and vice versa. Runs before StartSession.
 *
 * The cookie path includes the app's base path, so this also works when the app is installed in a
 * subfolder (e.g. https://getdemo.in/apollo_review/admin). Without the base path the browser never sends
 * the admin cookie back, the session (and CSRF token) is lost on every request, and login fails with 419.
 */
class PortalSessionCookie
{
    public function handle(Request $request, Closure $next)
    {
        $cookies = config('apollo.portal_cookies');
        $base = rtrim($request->getBasePath(), '/'); // '' at the domain root, '/apollo_review' in a subfolder

        if ($request->is('admin', 'admin/*')) {
            config(['session.cookie' => $cookies['admin'], 'session.path' => $base.'/admin', 'session.lifetime' => 60, 'session.expire_on_close' => true]);
        } elseif ($request->is('reseller', 'reseller/*')) {
            config(['session.cookie' => $cookies['reseller'], 'session.path' => $base.'/reseller']);
        } else {
            config(['session.cookie' => $cookies['customer'], 'session.path' => $base === '' ? '/' : $base]);
        }

        return $next($request);
    }
}
