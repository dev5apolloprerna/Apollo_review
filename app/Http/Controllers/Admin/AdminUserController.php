<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class AdminUserController extends Controller
{
    public function index()
    {
        return view('admin.admins', ['admins' => Admin::with('role')->get(), 'roles' => Role::with('permissions')->get(), 'permissions' => Permission::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|unique:admins,email', 'role_id' => 'required|exists:roles,id',
            'password' => ['required', Password::min(12)->letters()->numbers()->symbols()->mixedCase()]]);
        $this->guardSuper($request, $data['role_id']);
        Admin::create($data);

        return back()->with('status', 'Administrator created. They must enrol 2FA at first login.');
    }

    public function update(Request $request, Admin $admin)
    {
        $data = $request->validate(['role_id' => 'required|exists:roles,id', 'is_active' => 'boolean', 'reset_2fa' => 'boolean']);
        abort_if($admin->id === $request->user('admin')->id && ! $request->boolean('is_active'), 422, 'You cannot deactivate yourself.');
        $this->guardSuper($request, $data['role_id']);
        $admin->update(['role_id' => $data['role_id'], 'is_active' => $request->boolean('is_active')]);
        if ($request->boolean('reset_2fa')) {
            $admin->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        }
        app(\App\Services\AuditLogger::class)->log('admin.updated', $admin, null, $data);

        return back()->with('status', 'Administrator updated.');
    }

    /** Only Super Admins can grant the Super Admin role (role-escalation prevention). */
    private function guardSuper(Request $request, int $roleId): void
    {
        abort_if(Role::find($roleId)?->is_super && ! $request->user('admin')->role->is_super, 403);
    }

    public function storeRole(Request $request)
    {
        $data = $request->validate(['name' => 'required|alpha_dash|max:60|unique:roles,name', 'label' => 'required|string|max:120']);
        Role::create($data + ['is_super' => false]);

        return back()->with('status', 'Role created.');
    }

    public function role(Request $request, Role $role)
    {
        abort_if($role->is_super, 422, 'The Super Admin role always has every permission.');
        $role->permissions()->sync($request->validate(['permissions' => 'array', 'permissions.*' => 'exists:permissions,id'])['permissions'] ?? []);
        app(\App\Services\AuditLogger::class)->log('role.permissions', $role, null, ['permissions' => $request->input('permissions')]);

        return back()->with('status', 'Role permissions updated.');
    }

    public function audit(Request $request)
    {
        $q = AuditLog::latest('created_at');
        foreach (['actor_type', 'action'] as $f) {
            if ($v = $request->query($f)) {
                $q->where($f, 'like', $v.'%');
            }
        }

        return view('admin.audit', ['logs' => $q->paginate(50)->withQueryString()]);
    }
}
