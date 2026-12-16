<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\GoogleAccount;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Google\GoogleApiException;
use App\Services\Google\GoogleOAuth;
use App\Services\Google\GoogleReviewSync;
use App\Services\Reseller\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * "Continue with Google" — replaces the signup form.
 *
 *  login   (guest)          : signs in; creates the business account on the first visit; connects the Google account
 *                             that was used, so its Business Profiles and reviews are available straight away.
 *  connect (signed-in user) : adds another Google account to the same business account (multiple profiles/accounts).
 *
 * One consent screen asks for openid/email/profile + business.manage.
 */
class GoogleAuthController extends Controller
{
    public function __construct(private GoogleOAuth $oauth) {}

    /** Guest: start Google sign-in. */
    public function redirect(Request $request)
    {
        return $this->start($request, 'login');
    }

    /** Signed-in customer: connect one more Google account. */
    public function connect(Request $request)
    {
        if ($request->boolean('redirect')) {
            return $this->start($request, 'connect', $request->user('web'));
        }

        return view('customer.google.connect');
    }

    private function start(Request $request, string $mode, ?User $user = null)
    {
        if (! $this->oauth->configured()) {
            return $this->fail($mode, 'Google sign-in is not configured yet. Please contact support.');
        }
        $state = Str::random(40);
        $request->session()->put('google_oauth', [
            'state' => $state, 'mode' => $mode, 'user_id' => $user?->id, 'remember' => $request->boolean('remember', true),
        ]);

        return redirect()->away($this->oauth->authUrl($state));
    }

    /** Redirect flow return URL. (Blocked by ModSecurity on some shared hosts — the popup flow below avoids it.) */
    public function callback(Request $request, ResellerService $resellers, GoogleReviewSync $sync, AuditLogger $audit)
    {
        $flow = $request->session()->pull('google_oauth');
        $mode = $flow['mode'] ?? 'login';
        if (! $flow || ! is_string($request->query('state')) || ! hash_equals($flow['state'], $request->query('state'))) {
            return $this->fail($mode, 'Your Google sign-in session expired. Please try again.');
        }
        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->fail($mode, $request->query('error') === 'access_denied' ? 'Google sign-in was cancelled.' : 'Google sign-in failed. Please try again.');
        }
        if ($mode === 'connect' && $request->user('web')?->id !== ($flow['user_id'] ?? null)) {
            return $this->fail('login', 'Please sign in again.');
        }

        return $this->complete($request, $mode, (string) $request->query('code'), null, (bool) ($flow['remember'] ?? true), $resellers, $sync, $audit);
    }

    /**
     * Popup flow — guest "Continue with Google". The browser receives the code from Google's popup and POSTs it here
     * (JSON + CSRF token), so the URL with "iss=https://accounts.google.com" never hits the server's firewall.
     */
    public function popupLogin(Request $request, ResellerService $resellers, GoogleReviewSync $sync, AuditLogger $audit)
    {
        return $this->popup($request, 'login', $resellers, $sync, $audit);
    }

    /** Popup flow — signed-in customer connects another Google account. */
    public function popupConnect(Request $request, ResellerService $resellers, GoogleReviewSync $sync, AuditLogger $audit)
    {
        return $this->popup($request, 'connect', $resellers, $sync, $audit);
    }

    private function popup(Request $request, string $mode, ResellerService $resellers, GoogleReviewSync $sync, AuditLogger $audit)
    {
        $data = $request->validate(['code' => 'required|string|max:2048']);
        // Google's recommended CSRF check for the popup code flow (Laravel's CSRF token is checked as well).
        abort_unless($request->header('X-Requested-With') === 'XMLHttpRequest', 400);
        if (! $this->oauth->configured()) {
            return response()->json(['message' => 'Google sign-in is not configured yet. Please contact support.'], 422);
        }

        $response = $this->complete($request, $mode, $data['code'], 'postmessage', true, $resellers, $sync, $audit);

        // Messages are flashed to the session; the page just follows the redirect.
        return response()->json(['redirect' => $response->getTargetUrl()]);
    }

    private function complete(Request $request, string $mode, string $code, ?string $redirectUri, bool $remember,
        ResellerService $resellers, GoogleReviewSync $sync, AuditLogger $audit)
    {
        try {
            $tokens = $this->oauth->exchangeCode($code, $redirectUri);
            $info = $this->oauth->userInfo($tokens['access_token']);
        } catch (GoogleApiException $e) {
            Log::warning('Google OAuth failed', ['code' => $e->codeName, 'detail' => $e->detail]);

            return $this->fail($mode, $e->getMessage());
        }
        if (! filter_var($info['email_verified'] ?? false, FILTER_VALIDATE_BOOL)) {
            return $this->fail($mode, 'Your Google email address is not verified.');
        }

        if ($mode === 'connect') {
            $user = $request->user('web');
            if (! $user) {
                return $this->fail('login', 'Please sign in again.');
            }
            // Let this Google account also be used to sign in, when it is not someone else's login.
            if (! $user->google_id && ! User::where('google_id', $info['sub'])->exists()) {
                $user->forceFill(['google_id' => $info['sub']])->save();
            }
        } else {
            $user = $this->findOrCreateUser($request, $info, $resellers);
            if (! $user) {
                return $this->fail('login', 'This Google account cannot be used to sign in. Please contact support.');
            }
        }

        if ($mode === 'login') {
            Auth::guard('web')->login($user, $remember);
            $request->session()->regenerate();
        }

        // Google sends a refresh token only on a fresh consent. If this Google account already gave consent earlier
        // (e.g. an attempt that never finished) and we have no refresh token stored, reviews could not keep syncing:
        // revoke the old grant so the next "Connect Google account" shows the consent screen and returns one.
        $hasStoredRefresh = GoogleAccount::where('business_account_id', $user->business_account_id)
            ->where('google_id', $info['sub'])->whereNotNull('refresh_token')->exists();
        if (empty($tokens['refresh_token']) && ! $hasStoredRefresh) {
            $this->oauth->revokeToken($tokens['access_token']);

            return redirect()->route('google.connect')->with('warning',
                'Signed in. One more step: click "Connect Google account" and allow access once more, so your Google reviews can stay in sync.');
        }

        $account = $this->storeGoogleAccount($user, $info, $tokens);
        $audit->log('customer.google_connected', $user->businessAccount, null, ['google_email' => $account->email, 'mode' => $mode]);

        // Pull the profiles and the first page of reviews now, so the list is not empty on the first visit.
        $notice = null;
        if (! $account->hasBusinessScope()) {
            $notice = 'You signed in, but did not allow access to your Business Profiles. Use "Connect Google account" and tick the Business Profile permission to see your reviews.';
        } else {
            try {
                $sync->syncLocations($account);
                foreach ($account->locations()->where('is_enabled', true)->limit(5)->get() as $location) {
                    $sync->syncReviews($location, 1);
                }
            } catch (GoogleApiException $e) {
                $notice = 'Signed in. We could not load your Google reviews yet: '.$e->getMessage();
            }
        }

        $to = $mode === 'connect' ? redirect()->route('google.locations.index') : redirect()->intended(route('google.reviews.index'));

        return $notice ? $to->with('warning', $notice)
            : $to->with('status', $mode === 'connect' ? 'Google account '.$account->email.' connected.' : 'Welcome, '.$user->name.'!');
    }

    /** Disconnect a Google account (revokes Google access; its profiles and synced reviews are removed). */
    public function disconnect(Request $request, GoogleAccount $googleAccount, AuditLogger $audit)
    {
        $this->authorize('own', $googleAccount);
        $this->oauth->revoke($googleAccount);
        $email = $googleAccount->email;
        $googleAccount->delete();
        $audit->log('customer.google_disconnected', current_business(), null, ['google_email' => $email]);

        return redirect()->route('google.locations.index')->with('status', 'Google account '.$email.' disconnected.');
    }

    /**
     * 1) user already signed in with this Google account → that user
     * 2) a user with the same (Google-verified) email → link Google to it (existing password still works)
     * 3) otherwise → new business account + owner user (this replaces the old signup form)
     */
    private function findOrCreateUser(Request $request, array $info, ResellerService $resellers): ?User
    {
        $email = strtolower($info['email']);
        $user = User::where('google_id', $info['sub'])->first() ?? User::where('email', $email)->first();

        if ($user) {
            if ($user->google_id && $user->google_id !== $info['sub']) {
                return null; // same email, but a different Google account is already linked to this login
            }
            $user->forceFill([
                'google_id' => $info['sub'],
                'avatar_url' => $info['picture'] ?? $user->avatar_url,
                'email_verified_at' => $user->email_verified_at ?? now(),
                // Google proved the email belongs to them, so a reseller's temporary password no longer has to be changed first.
                'must_change_password' => false,
            ])->save();

            return $user;
        }

        $name = trim((string) ($info['name'] ?? '')) ?: Str::before($email, '@');
        $user = DB::transaction(function () use ($info, $email, $name) {
            $account = BusinessAccount::create(['name' => $name]);
            $user = new User(['name' => $name, 'email' => $email]);
            $user->business_account_id = $account->id;
            $user->role = 'owner';
            $user->forceFill([
                'google_id' => $info['sub'],
                'avatar_url' => $info['picture'] ?? null,
                'email_verified_at' => now(),
                'password' => null,
            ])->save();

            return $user;
        });

        // Reseller referral (?ref=CODE link → cookie), exactly as the old signup form did.
        if ($code = $request->cookie('apollo_ref')) {
            $resellers->attribute($user->businessAccount, $code, 'referral_link', $request->ip());
        }
        // Terms & Conditions are accepted on the next screen (EnsureTermsAccepted records IP + date/time).

        return $user;
    }

    private function storeGoogleAccount(User $user, array $info, array $tokens): GoogleAccount
    {
        $account = GoogleAccount::firstOrNew(['business_account_id' => $user->business_account_id, 'google_id' => $info['sub']]);
        $account->fill([
            'user_id' => $account->user_id ?? $user->id,
            'email' => strtolower($info['email']),
            'name' => $info['name'] ?? null,
            'avatar_url' => $info['picture'] ?? null,
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'] ?? $account->refresh_token,
            'token_expires_at' => now()->addSeconds((int) ($tokens['expires_in'] ?? 3600)),
            'scopes' => $tokens['scope'] ?? null,
            'status' => 'active',
            'last_error' => null,
        ])->save();

        return $account;
    }

    private function fail(string $mode, string $message)
    {
        return $mode === 'connect' && Auth::guard('web')->check()
            ? redirect()->route('google.locations.index')->withErrors(['google' => $message])
            : redirect()->route('login')->withErrors(['google' => $message]);
    }
}
