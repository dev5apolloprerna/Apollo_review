<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** "My profile" for the logged-in administrator: name, email and password. Available to every admin role. */
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('admin.profile', ['admin' => $request->user('admin')->load('role')]);
    }

    public function update(Request $request, AuditLogger $audit)
    {
        $admin = $request->user('admin');
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('admins', 'email')->ignore($admin->id)],
            // Changing the login email requires the current password.
            'current_password' => [Rule::requiredIf(strcasecmp($request->input('email'), $admin->email) !== 0), 'nullable', 'current_password:admin'],
        ], ['current_password.required' => 'Enter your current password to change your login email.']);

        $before = $admin->only(['name', 'email']);
        $admin->update(['name' => $data['name'], 'email' => strtolower($data['email'])]);
        $audit->log('admin.profile_updated', $admin, $before, $admin->only(['name', 'email']));

        return back()->with('status', 'Profile updated.');
    }

    public function password(Request $request, AuditLogger $audit)
    {
        $request->validate([
            'current_password' => 'required|current_password:admin',
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ], ['password.different' => 'The new password must be different from your current password.']);

        $admin = $request->user('admin');
        $admin->forceFill(['password' => $request->input('password')])->save(); // hashed by the model cast
        $request->session()->regenerate();
        $audit->log('admin.password_changed', $admin);

        return back()->with('status', 'Password changed successfully.');
    }
}
