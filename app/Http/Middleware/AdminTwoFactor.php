<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Admin two-factor authentication has been switched off: admins go straight to the panel after a
 * successful email + password login. This middleware is kept as a no-op so the 'admin.2fa' alias in
 * routes/admin.php keeps working without other changes.
 */
class AdminTwoFactor
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }
}
