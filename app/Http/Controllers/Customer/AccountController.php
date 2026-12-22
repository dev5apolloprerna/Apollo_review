<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\Mobile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function notifications(Request $request)
    {
        return view('customer.notifications', ['notifications' => $request->user('web')->notifications()->paginate(25)]);
    }

    public function markRead(Request $request)
    {
        $request->user('web')->unreadNotifications->markAsRead();

        return back();
    }

    public function edit(Request $request)
    {
        return view('customer.settings', ['user' => $request->user('web'), 'account' => current_business()]);
    }

    public function update(Request $request)
    {
        $user = $request->user('web');
        // Accounts created with Google have no mobile number yet; it is optional until they add one.
        // Country code from the dropdown (India +91 by default); the number is saved without it.
        $cc = Mobile::code($request->input('country_code', $user->country_code));
        $request->merge(['mobile' => Mobile::normalize($request->input('mobile'), $cc)]);
        $data = $request->validate(['name' => 'required|string|max:120', 'country_code' => Mobile::codeRule(),
            'mobile' => [$user->mobile ? 'required' : 'nullable', fn ($a, $v, $fail) => Mobile::isValid($v, $cc) ? null : $fail(Mobile::invalidMessage($cc)), 'unique:users,mobile,'.$user->id],
            'business_name' => 'required|string|max:160']);
        $user->update(['name' => $data['name']] + (empty($data['mobile']) ? [] : ['mobile' => $data['mobile'], 'country_code' => $cc]));
        current_business()->update(['name' => $data['business_name']]);

        return back()->with('status', 'Profile updated.');
    }

    public function password(Request $request)
    {
        // Google sign-in accounts have no password: they can set one (then email + password login also works).
        $current = $request->user('web')->hasPassword() ? 'required|current_password:web' : 'nullable';
        $request->validate(['current_password' => $current, 'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()]]);
        $request->user('web')->update(['password' => Hash::make($request->password)]);
        $request->session()->regenerate();

        return back()->with('status', 'Password changed.');
    }

    /** Customer may revoke optional reseller access; historical commission attribution is unaffected. */
    public function resellerAccess(Request $request, AuditLogger $audit)
    {
        $account = current_business();
        $allowed = $request->boolean('allowed');
        $account->update(['reseller_access_allowed' => $allowed]);
        $audit->log('customer.reseller_access', $account, null, ['allowed' => $allowed]);

        return back()->with('status', $allowed ? 'Your partner can assist with your setup.' : 'Partner access to your configuration has been revoked.');
    }

    /** Deletion request: personal/business data is removed after review; statutory financial records are retained. */
    public function requestDeletion(Request $request, AuditLogger $audit)
    {
        $request->validate(['confirm' => 'accepted', 'current_password' => $request->user('web')->hasPassword() ? 'required|current_password:web' : 'nullable']);
        $account = current_business();
        $account->update(['status' => 'deletion_requested', 'deletion_requested_at' => now()]);
        $audit->log('customer.deletion_requested', $account);

        return back()->with('status', 'Your deletion request was received. Our team will process it and confirm by email. Invoices are retained as required by law.');
    }
}
