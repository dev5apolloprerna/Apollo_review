<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\PolicyPage;
use App\Models\Setting;
use App\Models\User;
use App\Services\PolicyService;
use App\Services\Reseller\ResellerService;
use App\Support\Brand;
use App\Support\Gstin;
use App\Support\Mobile;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.customer.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::guard('web')->attempt($data, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }
        $request->session()->regenerate();

        // Reseller-created customer signing in with the auto-generated password → must choose their own first.
        if ($request->user('web')->must_change_password) {
            return redirect()->route('password.first');
        }

        return redirect()->intended(route('dashboard'));
    }

    /** First login with an auto-generated password: set own password + accept the terms. */
    public function showFirstPassword(Request $request)
    {
        $user = $request->user('web');
        if (! $user->must_change_password) {
            return redirect()->route('dashboard');
        }

        return view('auth.customer.first-password', ['user' => $user, 'policies' => PolicyPage::requiredFor('signup')]);
    }

    public function firstPassword(Request $request, PolicyService $policies)
    {
        $user = $request->user('web');
        if (! $user->must_change_password) {
            return redirect()->route('dashboard');
        }
        $request->validate([
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers(),
                fn ($a, $v, $fail) => Hash::check($v, $user->password) ? $fail('Choose a new password, different from the temporary one.') : null],
            'accept_terms' => 'accepted', 'accept_privacy' => 'accepted',
        ]);
        $user->forceFill(['password' => $request->password, 'must_change_password' => false, 'remember_token' => Str::random(60),
            'email_verified_at' => $user->email_verified_at ?? now()])->save();
        $policies->recordRequired('customer', $user->id, 'signup', $request->ip(), $request->userAgent());
        $user->recordTermsAcceptance($request);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Your password is set. Welcome to '.Brand::NAME.'!');
    }

    /** Email signup form while Google login is hidden; otherwise the account is created on the first Google sign-in. */
    public function showRegister(Request $request)
    {
        if (Setting::bool('google.customer_access')) {
            return redirect()->route('login', array_filter(['ref' => $request->query('ref')]))->with('status', 'Create your account in one step with "Continue with Google".');
        }

        return view('auth.customer.register', ['ref' => $request->query('ref', $request->cookie('apollo_ref')), 'policies' => PolicyPage::requiredFor('signup'), 'states' => Gstin::STATES]);
    }

    public function register(Request $request, PolicyService $policies, ResellerService $resellers)
    {
        abort_if(Setting::bool('google.customer_access'), 405);
        // Same canonical format as reseller-added customers, so "+91 98…" and "98…" count as the same number.
        // Country code from the dropdown (India +91 by default); the number is saved without it.
        $cc = Mobile::code($request->input('country_code'));
        $request->merge(['mobile' => Mobile::normalize($request->input('mobile'), $cc), 'email' => strtolower(trim((string) $request->input('email'))),
            'gstin' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('gstin'))) ?: null]);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'business_name' => 'required|string|max:160',
            'email' => (app()->isProduction() ? 'required|email:rfc,dns' : 'required|email:rfc').'|max:190|unique:users,email',
            'country_code' => Mobile::codeRule(),
            // Signup: always exactly 10 digits (21 Dec 2026), whatever the country code; India also starts with 6–9.
            'mobile' => ['required', fn ($a, $v, $fail) => preg_match('/^\d{10}$/', (string) $v) && ($cc !== Mobile::DEFAULT_COUNTRY || Mobile::isValid($v, $cc)) ? null
                : $fail($cc === Mobile::DEFAULT_COUNTRY ? Mobile::invalidMessage($cc) : 'Enter a 10-digit mobile number (without +'.$cc.').'), 'unique:users,mobile'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
            'accept_terms' => 'accepted',
            'accept_privacy' => 'accepted',
            'referral_code' => 'nullable|string|max:20',
            // Optional for the free trial: City, State, Country and GST number.
            // City, State, Country, GST: India = state list + GST check; other country = typed state / city, no GST.
        ] + \App\Support\Location::rules($request) + [
        ], ['mobile.unique' => 'This mobile number is already registered.', 'gstin.size' => 'A GST number has 15 characters.']);

        $user = DB::transaction(function () use ($data, $request, $policies, $cc) {
            $account = BusinessAccount::create(['name' => $data['business_name']] + array_filter([
                'city' => trim((string) ($data['city'] ?? '')), 'state' => $data['state'] ?? null,
                'country' => \App\Support\Location::country($data['country'] ?? null), 'gstin' => $data['gstin'] ?? null,
            ], fn ($v) => $v !== null && $v !== ''));
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'country_code' => $cc, 'mobile' => $data['mobile'], 'password' => $data['password']]);
            $user->business_account_id = $account->id;
            $user->role = 'owner';
            $user->save();
            $user->recordTermsAcceptance($request);
            $policies->recordRequired('customer', $user->id, 'signup', $request->ip(), $request->userAgent());

            return $user;
        });
        $typed = $data['referral_code'] ?? null;
        if ($code = $typed ?: $request->cookie('apollo_ref')) {
            $resellers->attribute($user->businessAccount, $code, $typed ? 'referral_code' : 'referral_link', $request->ip());
        }
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $next = redirect()->route('verification.notice')->withoutCookie('apollo_ref');
        try {
            event(new Registered($user));
        } catch (\Throwable $e) {
            // The account exists: a mail problem must not look like a failed signup. "Resend" is on the next page.
            report($e);

            return $next->withErrors(['email' => 'Your account is created, but we could not send the verification email. Please click resend in a few minutes.']);
        }

        return $next;
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function verifyNotice(Request $request)
    {
        return $request->user('web')->hasVerifiedEmail() ? redirect()->route('dashboard') : view('auth.customer.verify');
    }

    public function verify(EmailVerificationRequest $request)
    {
        $request->fulfill();

        return redirect()->route('onboarding.show', 1)->with('status', 'Email verified. Let\'s set up your business.');
    }

    public function resendVerification(Request $request)
    {
        $user = $request->user('web');
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            Log::error('Verification email resend failed', ['user' => $user->id, 'email' => $user->email, 'error' => $e->getMessage()]);
            report($e);

            return back()->withErrors(['email' => 'We could not send the email right now. Please try again in a few minutes.'
                .(config('app.debug') ? ' [Mail error: '.$e->getMessage().']' : '')]);
        }

        return back()->with('status', 'A new verification link has been sent to '.$user->email.'. It is valid for 24 hours.');
    }

    /** Accounts without a recorded Terms & Conditions acceptance are asked once (see EnsureTermsAccepted). */
    public function showTerms(Request $request)
    {
        if ($request->user('web')->terms_accepted_at) {
            return redirect()->intended(route('dashboard'));
        }

        return view('auth.customer.terms', ['policies' => PolicyPage::requiredFor('signup')]);
    }

    public function acceptTerms(Request $request, PolicyService $policies)
    {
        $request->validate(['accept_terms' => 'accepted', 'accept_privacy' => 'accepted'], [
            'accept_terms.accepted' => 'Please accept the Terms & Conditions to continue.',
            'accept_privacy.accepted' => 'Please confirm you have read the Privacy Policy.',
        ]);
        $user = $request->user('web');
        if (! $user->terms_accepted_at) {
            $user->recordTermsAcceptance($request);
            $policies->recordRequired('customer', $user->id, 'signup', $request->ip(), $request->userAgent());
        }

        return redirect()->intended(route('dashboard'))->with('status', 'Thank you. Your acceptance of the Terms & Conditions has been recorded.');
    }

    public function showForgot()
    {
        return view('auth.forgot', ['action' => route('password.email'), 'portal' => 'Business']);
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::broker('users')->sendResetLink($request->only('email'));

        // Same response whether or not the account exists (no user enumeration).
        return back()->with('status', 'If an account exists for that email, a reset link has been sent.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email'), 'action' => route('password.update')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()]]);
        $status = Password::broker('users')->reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            // Choosing a password via the reset link also clears the "must change temporary password" flag.
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'must_change_password' => false])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    /** Old-style reseller invitations (activation link) keep working: the customer chooses their own password. */
    public function showActivation(string $token)
    {
        $user = $this->invited($token);

        return view('auth.customer.activate', ['user' => $user, 'token' => $token, 'policies' => PolicyPage::requiredFor('signup')]);
    }

    public function activate(Request $request, string $token, PolicyService $policies)
    {
        $user = $this->invited($token);
        $request->validate(['password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()], 'accept_terms' => 'accepted', 'accept_privacy' => 'accepted']);
        $user->forceFill(['password' => $request->password, 'activation_token' => null, 'activation_expires_at' => null, 'email_verified_at' => now(), 'must_change_password' => false])->save();
        $policies->recordRequired('customer', $user->id, 'signup', $request->ip(), $request->userAgent());
        $user->recordTermsAcceptance($request);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('onboarding.show', 1);
    }

    private function invited(string $token): User
    {
        $user = User::where('activation_token', hash('sha256', $token))->first();
        abort_if(! $user || $user->activation_expires_at?->isPast(), 404, 'This invitation link is invalid or has expired.');

        return $user;
    }
}
