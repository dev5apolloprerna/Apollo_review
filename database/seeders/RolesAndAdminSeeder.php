<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('apollo.admin_permissions') as $p) {
            Permission::firstOrCreate(['name' => $p]);
        }
        $super = Role::firstOrCreate(['name' => 'super_admin'], ['label' => 'Super Admin', 'is_super' => true]);
        $roles = [
            'finance' => ['Finance & Accounts', ['finance.view', 'finance.manage', 'invoices.manage', 'refunds.manage', 'reports.export', 'payouts.process', 'customers.view', 'resellers.view', 'audit.view']],
            'support' => ['Customer Support', ['customers.view', 'support.manage', 'orders.manage', 'subscriptions.extend']],
            'reseller_manager' => ['Reseller Manager', ['resellers.view', 'resellers.manage', 'commissions.approve', 'customers.view', 'reports.export']],
            'content' => ['Content Manager', ['cms.manage']],
        ];
        foreach ($roles as $name => [$label, $perms]) {
            $role = Role::firstOrCreate(['name' => $name], ['label' => $label]);
            $role->permissions()->sync(Permission::whereIn('name', $perms)->pluck('id'));
        }
        if (! Admin::exists()) {
            Admin::create([
                'name' => 'Super Admin', 'email' => env('APOLLO_ADMIN_EMAIL', 'admin@example.com'),
                'password' => env('APOLLO_ADMIN_PASSWORD', 'change-me-now-please'), 'role_id' => $super->id,
            ]);
        }
    }
}
