<?php

namespace Tests\Feature;

use App\Models\ReviewCampaign;
use App\Models\User;
use Tests\TestCase;

class TrialProfilesOnboardingTest extends TestCase
{
    public function test_finished_setup_goes_straight_to_dashboard(): void
    {
        $c = $this->customer(); // onboarded account with a live QR
        $this->actingAs($c['user'])->get(route('onboarding.show', 1))->assertRedirect(route('dashboard'));
        $this->actingAs($c['user'])->get(route('dashboard'))->assertOk();
    }

    public function test_unfinished_setup_resumes_at_the_right_step(): void
    {
        $user = User::factory()->owner()->create();
        $user->businessAccount->forceFill(['onboarded_at' => null])->save();
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('onboarding.show', 1));
        $this->actingAs($user)->get(route('onboarding.show', 4))->assertRedirect(route('onboarding.show', 1));
    }

    public function test_more_business_profiles_each_get_their_own_qr(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        foreach (['Second Branch', 'Third Branch'] as $name) {
            $this->actingAs($c['user'])->post(route('profiles.store'), ['name' => $name, 'preferred_language' => 'en'])->assertSessionHasNoErrors();
        }
        $this->assertSame(3, $c['account']->profiles()->count());
        $this->assertSame(3, ReviewCampaign::where('business_account_id', $c['account']->id)->count());
        $this->actingAs($c['user'])->get(route('profiles.index'))->assertOk()->assertSee('Second Branch — Main QR')->assertSee('Choose plan');
    }
}
