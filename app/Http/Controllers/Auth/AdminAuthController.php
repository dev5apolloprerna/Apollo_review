<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\AuditLogger;
use App\Support\Totp;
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
        $request->session()->forget('admin_2fa_passed');

        return redirect()->route(Auth::guard('admin')->user()->two_factor_confirmed_at ? 'admin.2fa.challenge' : 'admin.2fa.setup');
    }

    public function setup2fa(Request $request)
    {
        $admin = $request->user('admin');
        if ($admin->two_factor_confirmed_at) {
            return redirect()->route('admin.2fa.challenge');
        }
        $secret = $request->session()->get('admin_2fa_secret') ?? Totp::generateSecret();
        $request->session()->put('admin_2fa_secret', $secret);

        $uri = Totp::uri($secret, $admin->email);
        $qr = 'data:image/png;base64,'.base64_encode(\Endroid\QrCode\Builder\Builder::create()->writer(new \Endroid\QrCode\Writer\PngWriter)->data($uri)->size(240)->margin(8)->build()->getString());

        return view('auth.admin.2fa-setup', ['secret' => $secret, 'uri' => $uri, 'qr' => $qr]);
    }

    public function confirm2fa(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $secret = $request->session()->get('admin_2fa_secret');
        if (! $secret || ! Totp::verify($secret, $request->code)) {
            throw ValidationException::withMessages(['code' => 'Invalid code. Check your authenticator app clock and try again.']);
        }
        $admin = $request->user('admin');
        $admin->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget('admin_2fa_secret');
        $request->session()->put('admin_2fa_passed', true);
        $request->session()->regenerate();
        $this->audit->log('admin.2fa_enrolled', $admin);

        return redirect()->route('admin.dashboard');
    }

    public function challenge(Request $request)
    {
        if ($request->session()->get('admin_2fa_passed')) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.admin.2fa-challenge');
    }

    public function verify2fa(Request $request)
    {
        $request->validate(['code' => 'required|string']);
        $admin = $request->user('admin');
        if (! $admin->two_factor_secret || ! Totp::verify($admin->two_factor_secret, $request->code)) {
            $this->audit->log('admin.2fa_failed', $admin);
            throw ValidationException::withMessages(['code' => 'Invalid authentication code.']);
        }
        $request->session()->put('admin_2fa_passed', true);
        $request->session()->regenerate();
        $this->audit->log('admin.2fa_passed', $admin);

        return redirect()->intended(route('admin.dashboard'));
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
