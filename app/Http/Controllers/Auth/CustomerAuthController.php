<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\PolicyPage;
use App\Models\User;
use App\Services\PolicyService;
use App\Services\Reseller\ResellerService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(Request $request)
    {
        return view('auth.customer.register', [
            'ref' => $request->query('ref', $request->cookie('apollo_ref')),
            'policies' => PolicyPage::requiredFor('signup'),
        ]);
    }

    public function register(Request $request, PolicyService $policies, ResellerService $resellers)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'business_name' => 'required|string|max:160',
            'email' => (app()->isProduction() ? 'required|email:rfc,dns' : 'required|email:rfc').'|max:190|unique:users,email',
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users,mobile'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
            'accept_terms' => 'accepted',
            'accept_privacy' => 'accepted',
            'referral_code' => 'nullable|string|max:20',
        ], ['mobile.regex' => 'Enter a valid 10-digit Indian mobile number.', 'mobile.unique' => 'This mobile number is already registered.']);

        // Trial-abuse check: one trial per verified email / mobile; disposable patterns blocked by email:dns.
        $user = DB::transaction(function () use ($data) {
            $account = BusinessAccount::create(['name' => $data['business_name']]);
            $user = new User(['name' => $data['name'], 'email' => strtolower($data['email']), 'mobile' => $data['mobile'], 'password' => $data['password']]);
            $user->business_account_id = $account->id;
            $user->role = 'owner';
            $user->save();

            return $user;
        });
        $policies->recordRequired('customer', $user->id, 'signup', $request->ip());
        $code = $data['referral_code'] ?: $request->cookie('apollo_ref');
        if ($code) {
            $resellers->attribute($user->businessAccount, $code, $data['referral_code'] ? 'referral_code' : 'referral_link', $request->ip());
        }
        event(new Registered($user));
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')->withoutCookie('apollo_ref');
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
        $request->user('web')->sendEmailVerificationNotification();

        return back()->with('status', 'A new verification link has been sent.');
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
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }

    /** Reseller-invited customers activate their own account and choose their own password. */
    public function showActivation(string $token)
    {
        $user = $this->invited($token);

        return view('auth.customer.activate', ['user' => $user, 'token' => $token, 'policies' => PolicyPage::requiredFor('signup')]);
    }

    public function activate(Request $request, string $token, PolicyService $policies)
    {
        $user = $this->invited($token);
        $request->validate(['password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()], 'accept_terms' => 'accepted', 'accept_privacy' => 'accepted']);
        $user->forceFill(['password' => $request->password, 'activation_token' => null, 'activation_expires_at' => null, 'email_verified_at' => now()])->save();
        $policies->recordRequired('customer', $user->id, 'signup', $request->ip());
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
