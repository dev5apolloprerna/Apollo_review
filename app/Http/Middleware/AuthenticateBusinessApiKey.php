<?php

namespace App\Http\Middleware;

use App\Models\BusinessApiKey;
use Closure;
use Illuminate\Http\Request;

/**
 * Business API authentication. Send the key as "Authorization: Bearer ar_live_…" (or "X-Api-Key: ar_live_…").
 * The key gives read-only access to that one business account's data.
 */
class AuthenticateBusinessApiKey
{
    public function handle(Request $request, Closure $next)
    {
        $plain = $request->bearerToken() ?: $request->header('X-Api-Key');
        $key = $plain ? BusinessApiKey::findActive($plain) : null;
        if (! $key) {
            return response()->json(['ok' => false, 'error' => 'Missing or invalid API key.', 'code' => 'unauthenticated'], 401);
        }
        $account = $key->businessAccount;
        if (! $account || ! in_array($account->status, ['active', 'deletion_requested'], true)) {
            return response()->json(['ok' => false, 'error' => 'This account is not active.', 'code' => 'account_inactive'], 403);
        }
        if (! $key->last_used_at || $key->last_used_at->lt(now()->subMinute())) {
            $key->forceFill(['last_used_at' => now(), 'last_used_ip' => $request->ip()])->saveQuietly();
        }
        $request->attributes->set('business_account', $account);
        $request->attributes->set('api_key', $key);

        return $next($request);
    }
}
