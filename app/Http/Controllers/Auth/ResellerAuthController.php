<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\PolicyPage;
use App\Models\ResellerUser;
use App\Services\Reseller\ResellerService;
use App\Support\Gstin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class ResellerAuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.reseller.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::guard('reseller')->attempt($data, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('reseller.dashboard'));
    }

    public function showApply()
    {
        return view('auth.reseller.apply', ['policies' => PolicyPage::requiredFor('reseller_signup'), 'states' => Gstin::STATES]);
    }

    public function apply(Request $request, ResellerService $service)
    {
        $data = $request->validate([
            'contact_name' => 'required|string|max:120', 'company_name' => 'required|string|max:160',
            'business_type' => 'required|string|max:60', 'email' => (app()->isProduction() ? 'required|email:rfc,dns' : 'required|email:rfc').'|max:190|unique:reseller_users,email',
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'], 'website' => 'nullable|url|max:190',
            'address' => 'required|string|max:255', 'city' => 'required|string|max:100', 'state_code' => 'required|in:'.implode(',', array_keys(Gstin::STATES)),
            'pin_code' => ['required', 'regex:/^\d{6}$/'], 'gst_registered' => 'boolean',
            'gstin' => ['nullable', 'required_if:gst_registered,1', fn ($a, $v, $fail) => $v && ! Gstin::isValid($v, $request->state_code) ? $fail('Enter a valid GSTIN for the selected state.') : null],
            'pan' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'], 'expected_volume' => 'nullable|string|max:60',
            'reason_for_joining' => 'nullable|string|max:1000',
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()],
            'accept_agreement' => 'accepted', 'accept_privacy' => 'accepted',
        ]);
        $data['state'] = Gstin::STATES[$data['state_code']];
        $data['gstin'] = isset($data['gstin']) ? strtoupper($data['gstin']) : null;
        $reseller = $service->apply($data, $request->ip());
        Auth::guard('reseller')->login($reseller->users()->first());
        $request->session()->regenerate();

        return redirect()->route($reseller->fresh()->isOperational() ? 'reseller.dashboard' : 'reseller.pending');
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
            $u->forceFill(['password' => $p, 'remember_token' => Str::random(60)])->save();
        });

        return $status === Password::PASSWORD_RESET ? redirect()->route('reseller.login')->with('status', __($status)) : back()->withErrors(['email' => __($status)]);
    }
}
