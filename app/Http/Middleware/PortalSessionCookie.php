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
 *
 * Plain-HTTP fix (local http://127.0.0.1:8000): browsers silently REJECT cookies whose name starts with
 * "__Host-" / "__Secure-" or that are marked Secure when the page is not HTTPS. The session is then lost
 * and every form (signup, login) fails with "419 Page Expired". On non-HTTPS requests outside production
 * the prefix is stripped and the Secure flag is turned off. Production over HTTPS is unchanged.
 */
class PortalSessionCookie
{
    public function handle(Request $request, Closure $next)
    {
        $cookies = (array) config('apollo.portal_cookies', []) + [
            'admin' => 'apollo_admin_session',
            'reseller' => 'apollo_reseller_session',
            'customer' => 'apollo_session',
        ];
        $base = rtrim($request->getBasePath(), '/'); // '' at the domain root, '/apollo_review' in a subfolder

        $insecureLocal = ! $request->isSecure() && ! app()->isProduction();
        if ($insecureLocal) {
            $cookies = array_map(fn ($name) => preg_replace('/^__(Host|Secure)-/', '', (string) $name), $cookies);
            config(['session.secure' => false]);
        }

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
