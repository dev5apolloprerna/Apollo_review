<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequireAdminPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $admin = $request->user('admin');
        foreach ($permissions as $p) {
            if ($admin && $admin->hasPermission($p)) {
                return $next($request);
            }
        }
        abort(403, 'You do not have permission for this action.');
    }
}
