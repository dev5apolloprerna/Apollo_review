<?php

namespace App\Services\Google;

use App\Models\GoogleAccount;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Google OAuth 2.0 (authorization code flow, offline access) without extra packages.
 * One consent screen gives both the sign-in identity (openid email profile) and access to the
 * customer's Business Profiles (business.manage), so "Continue with Google" also connects their reviews.
 */
class GoogleOAuth
{
    public const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    public const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';

    public const BUSINESS_SCOPE = 'https://www.googleapis.com/auth/business.manage';

    public const SCOPES = ['openid', 'email', 'profile', self::BUSINESS_SCOPE];

    public function configured(): bool
    {
        return (bool) config('services.google.client_id') && (bool) config('services.google.client_secret');
    }

    public function redirectUri(): string
    {
        return config('services.google.redirect') ?: route('google.callback');
    }

    public function authUrl(string $state, ?string $loginHint = null): string
    {
        return self::AUTH_URL.'?'.http_build_query(array_filter([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => implode(' ', self::SCOPES),
            'access_type' => 'offline',          // refresh token, so reviews can be synced later
            'prompt' => 'consent select_account', // always return a refresh token; let the user pick the account
            'include_granted_scopes' => 'true',
            'state' => $state,
            'login_hint' => $loginHint,
        ]), '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array{access_token:string,refresh_token?:string,expires_in:int,scope:string,id_token?:string} */
    /**
     * $redirectUri: null = the redirect flow (/auth/google/callback); 'postmessage' = the popup flow (Google Identity
     * Services code client), where Google gives the code to the page's JavaScript instead of redirecting to the server.
     */
    public function exchangeCode(string $code, ?string $redirectUri = null): array
    {
        return $this->tokenRequest([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri ?? $this->redirectUri(),
        ]);
    }

    /** Revoke one token (revoking it ends the whole grant, so the next consent returns a fresh refresh token). */
    public function revokeToken(string $token): void
    {
        try {
            Http::asForm()->timeout(10)->post(self::REVOKE_URL, ['token' => $token]);
        } catch (\Throwable) {
            // best effort
        }
    }

    /** @return array{sub:string,email:string,email_verified:bool,name?:string,picture?:string} */
    public function userInfo(string $accessToken): array
    {
        try {
            $res = Http::withToken($accessToken)->acceptJson()->timeout(15)->get(self::USERINFO_URL);
        } catch (ConnectionException) {
            throw new GoogleApiException('timeout', 'Google did not respond. Please try again.');
        }
        if (! $res->successful() || ! $res->json('sub') || ! $res->json('email')) {
            throw new GoogleApiException('http_'.$res->status(), 'We could not read your Google profile. Please try again.', (string) $res->body());
        }

        return $res->json();
    }

    /** A valid access token for the account, refreshed when it expires within a minute. */
    public function accessToken(GoogleAccount $account, bool $force = false): string
    {
        if (! $force && $account->access_token && $account->token_expires_at && $account->token_expires_at->gt(now()->addMinute())) {
            return $account->access_token;
        }
        if (! $account->refresh_token) {
            $this->markReconnect($account, 'No refresh token stored.');
        }
        try {
            $tokens = $this->tokenRequest(['grant_type' => 'refresh_token', 'refresh_token' => $account->refresh_token]);
        } catch (GoogleApiException $e) {
            if ($e->codeName === 'invalid_grant') {
                $this->markReconnect($account, 'Access was revoked or expired.');
            }
            throw $e;
        }
        $account->forceFill([
            'access_token' => $tokens['access_token'],
            'token_expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'refresh_token' => $tokens['refresh_token'] ?? $account->refresh_token,
            'status' => 'active',
            'last_error' => null,
        ])->save();

        return $account->access_token;
    }

    public function revoke(GoogleAccount $account): void
    {
        $token = $account->refresh_token ?: $account->access_token;
        if (! $token) {
            return;
        }
        try {
            Http::asForm()->timeout(10)->post(self::REVOKE_URL, ['token' => $token]);
        } catch (\Throwable) {
            // Revoking is best effort; the tokens are deleted locally anyway.
        }
    }

    private function tokenRequest(array $params): array
    {
        try {
            $res = Http::asForm()->acceptJson()->timeout(15)->post(self::TOKEN_URL, $params + [
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
            ]);
        } catch (ConnectionException) {
            throw new GoogleApiException('timeout', 'Google did not respond. Please try again.');
        }
        if (! $res->successful() || ! $res->json('access_token')) {
            $error = (string) ($res->json('error') ?? 'http_'.$res->status());

            throw new GoogleApiException($error === 'invalid_grant' ? 'invalid_grant' : 'token_error',
                'Google sign-in could not be completed. Please try again.', (string) $res->json('error_description', $error));
        }

        return $res->json();
    }

    private function markReconnect(GoogleAccount $account, string $why): never
    {
        $account->forceFill(['status' => 'reconnect_required', 'last_error' => $why])->save();

        throw new GoogleApiException('reconnect', 'Google access for '.$account->email.' has expired. Please reconnect this Google account.');
    }
}
