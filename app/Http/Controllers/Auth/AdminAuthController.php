<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function showLogin()
    {
        return view('auth.admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::guard('admin')->attempt($data + ['is_active' => true])) {
            $this->audit->log('admin.login_failed', null, null, ['email' => $data['email']]);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }
        $request->session()->regenerate();
        $this->audit->log('admin.login', Auth::guard('admin')->user());

        // Two-factor authentication is disabled: go straight to the admin panel.
        return redirect()->intended(route('admin.dashboard'));
    }

    // Two-factor authentication is disabled. The old 2FA URLs simply forward to the dashboard.
    public function setup2fa(Request $request)
    {
        return redirect()->route('admin.dashboard');
    }

    public function confirm2fa(Request $request)
    {
        return redirect()->route('admin.dashboard');
    }

    public function challenge(Request $request)
    {
        return redirect()->route('admin.dashboard');
    }

    public function verify2fa(Request $request)
    {
        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $this->audit->log('admin.logout', $request->user('admin'));
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function showForgot()
    {
        return view('auth.forgot', ['action' => route('admin.password.email'), 'portal' => 'Admin']);
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::broker('admins')->sendResetLink($request->only('email'));

        return back()->with('status', 'If an account exists for that email, a reset link has been sent.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email'), 'action' => route('admin.password.update')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->numbers()->symbols()->mixedCase()]]);
        $status = Password::broker('admins')->reset($request->only('email', 'password', 'password_confirmation', 'token'), function (Admin $a, string $p) {
            $a->forceFill(['password' => $p, 'remember_token' => Str::random(60)])->save();
            app(AuditLogger::class)->log('admin.password_reset', $a);
        });

        return $status === Password::PASSWORD_RESET ? redirect()->route('admin.login')->with('status', __($status)) : back()->withErrors(['email' => __($status)]);
    }
}
