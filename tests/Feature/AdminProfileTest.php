<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    public function test_admin_can_view_profile(): void
    {
        $this->actingAsAdmin()->get(route('admin.profile'))->assertOk()->assertSee('Change password');
    }

    public function test_admin_changes_password_with_current_password(): void
    {
        $admin = $this->admin();
        $admin->save();
        $this->actingAsAdmin($admin)->put(route('admin.profile.password'), [
            'current_password' => 'Secret-Pass-123!', 'password' => 'Brand-New-Pass-456!', 'password_confirmation' => 'Brand-New-Pass-456!',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Brand-New-Pass-456!', $admin->fresh()->password));
    }

    public function test_wrong_current_password_or_weak_password_is_rejected(): void
    {
        $admin = $this->admin();
        $admin->save();
        $this->actingAsAdmin($admin)->put(route('admin.profile.password'), [
            'current_password' => 'wrong', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['current_password', 'password']);
        $this->assertTrue(Hash::check('Secret-Pass-123!', $admin->fresh()->password));
    }

    public function test_email_change_requires_current_password(): void
    {
        $admin = $this->admin();
        $admin->save();
        $this->actingAsAdmin($admin)->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'new@admin.test'])
            ->assertSessionHasErrors('current_password');
        $this->actingAsAdmin($admin)->put(route('admin.profile.update'), ['name' => 'New Name', 'email' => 'new@admin.test', 'current_password' => 'Secret-Pass-123!'])
            ->assertSessionHasNoErrors();
        $this->assertSame('new@admin.test', $admin->fresh()->email);
    }
}
