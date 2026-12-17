<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PolicyPage;
use App\Models\ResellerUser;
use App\Services\PolicyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Reseller authentication. Public self-registration has been removed — resellers are created by Admin
 * (Admin\ResellerController@store) and receive a temporary password by email.
 */
class ResellerAuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.reseller.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $data['email'] = strtolower($data['email']);
        if (! Auth::guard('reseller')->attempt($data, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }
        $request->session()->regenerate();

        if ($request->user('reseller')->must_change_password) {
            return redirect()->route('reseller.first-login');
        }

        return redirect()->intended(route('reseller.dashboard'));
    }

    /** First sign-in with the emailed temporary password: choose own password. The terms page comes right after. */
    public function showFirstLogin(Request $request)
    {
        if (! $request->user('reseller')->must_change_password) {
            return redirect()->route('reseller.dashboard');
        }

        return view('auth.reseller.first-login');
    }

    public function firstLogin(Request $request)
    {
        $user = $request->user('reseller');
        abort_unless($user->must_change_password, 403);
        $request->validate([
            'current_password' => 'required|current_password:reseller',
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRule::min(10)->letters()->numbers()],
        ], ['password.different' => 'Choose a new password — not the temporary one from the email.']);

        $user->forceFill(['password' => Hash::make($request->password), 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();

        return redirect()->route('reseller.dashboard')->with('status', 'Welcome! Your password has been set.');
    }

    /** Terms & Conditions on the first login, and again after an update that requires it (see EnsureTermsAccepted). */
    public function showTerms(Request $request, PolicyService $policies)
    {
        $user = $request->user('reseller');
        if ($user->must_change_password) {
            return redirect()->route('reseller.first-login');
        }
        $updated = $user->terms_accepted_at ? $policies->pendingReacceptance('reseller', $user->id, 'reseller_signup') : null;
        if ($updated?->isEmpty()) {
            return redirect()->intended(route('reseller.dashboard'));
        }

        return view('auth.reseller.terms', ['policies' => PolicyPage::requiredFor('reseller_signup')->load('currentVersion'), 'updated' => $updated?->pluck('id')->all() ?? []]);
    }

    public function acceptTerms(Request $request, PolicyService $policies)
    {
        $user = $request->user('reseller');
        if ($user->must_change_password) {
            return redirect()->route('reseller.first-login');
        }
        $rules = ['accept_terms' => 'accepted'];
        if (PolicyPage::requiredFor('reseller_signup')->contains('slug', 'privacy-policy')) {
            $rules['accept_privacy'] = 'accepted';
        }
        $request->validate($rules, [
            'accept_terms.accepted' => 'Please accept the Terms & Conditions to continue.',
            'accept_privacy.accepted' => 'Please confirm you have read the Privacy Policy.',
        ]);
        if (! $user->terms_accepted_at || $policies->pendingReacceptance('reseller', $user->id, 'reseller_signup')->isNotEmpty()) {
            DB::transaction(function () use ($user, $request, $policies) {
                $user->recordTermsAcceptance($request);
                $policies->recordRequired('reseller', $user->id, 'reseller_signup', $request->ip(), $request->userAgent());
            });
        }

        return redirect()->intended(route('reseller.dashboard'))->with('status', 'Thank you. Your acceptance of the Terms & Conditions has been recorded.');
    }

    public function pending(Request $request)
    {
        $reseller = $request->user('reseller')->reseller;
        if ($reseller->isOperational()) {
            return redirect()->route('reseller.dashboard');
        }

        return view('reseller.pending', compact('reseller'));
    }

    public function logout(Request $request)
    {
        Auth::guard('reseller')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('reseller.login');
    }

    public function showForgot()
    {
        return view('auth.forgot', ['action' => route('reseller.password.email'), 'portal' => 'Reseller']);
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::broker('reseller_users')->sendResetLink($request->only('email'));

        return back()->with('status', 'If an account exists for that email, a reset link has been sent.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email'), 'action' => route('reseller.password.update')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()]]);
        $status = Password::broker('reseller_users')->reset($request->only('email', 'password', 'password_confirmation', 'token'), function (ResellerUser $u, string $p) {
            // A reset via email also proves ownership, so the temporary-password flag is cleared.
            $u->forceFill(['password' => $p, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
        });

        return $status === Password::PASSWORD_RESET ? redirect()->route('reseller.login')->with('status', __($status)) : back()->withErrors(['email' => __($status)]);
    }
}
