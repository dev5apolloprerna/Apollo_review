<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\Subscription;
use App\Services\PublicReviewService;
use App\View\RenewalNotices;
use Tests\TestCase;

class QrLinkAndReviewTest extends TestCase
{
    public function test_qr_link_is_profile_slug_reviews_and_guid(): void
    {
        $c = $this->customer();
        $url = $c['campaign']->fresh()->publicUrl();
        $this->assertMatchesRegularExpression('#/smile-dental/reviews/[0-9a-f-]{36}$#', $url);
        $this->get($url)->assertOk()->assertSee('Smile Dental');
    }

    public function test_old_links_and_old_slug_redirect_to_current_link(): void
    {
        $c = $this->customer();
        $campaign = $c['campaign']->fresh();
        $this->get('/r/'.$campaign->public_id)->assertRedirect($campaign->publicUrl());
        // Previous printed format /<slug>/<GUID>
        $this->get('/smile-dental/'.$campaign->qr_uuid)->assertRedirect($campaign->publicUrl());
        $this->get('/old-name/reviews/'.$campaign->qr_uuid)->assertRedirect($campaign->publicUrl());
        $this->get('/smile-dental/reviews/00000000-0000-0000-0000-000000000000')->assertNotFound();
        $this->get('/smile-dental/00000000-0000-0000-0000-000000000000')->assertNotFound();
    }

    public function test_two_profiles_get_their_own_links_and_reserved_words_are_avoided(): void
    {
        $c = $this->customer();
        $eye = BusinessProfile::create(['business_account_id' => $c['account']->id, 'name' => 'Smile Dental']);
        $this->assertSame('smile-dental-2', $eye->slug);
        $login = BusinessProfile::create(['business_account_id' => $c['account']->id, 'name' => 'Login']);
        $this->assertSame('login-reviews', $login->slug);
    }

    public function test_customer_review_text_is_saved_and_google_choice_recorded(): void
    {
        $c = $this->customer();
        $svc = app(PublicReviewService::class);
        $s = $svc->start($c['campaign'], 'en', null, '10.1.1.1');
        $q = $c['campaign']->activeVersion->questions;
        $svc->submit($s, [$q[0]->id => 5], null);

        $this->postJson(route('qr.review', [$c['campaign']->public_id, $s->uuid]), ['review' => 'Great cleaning, very gentle staff.', 'action' => 'google'])->assertOk();
        $s = $s->fresh();
        $this->assertSame('Great cleaning, very gentle staff.', $s->review_text);
        $this->assertNotNull($s->google_redirected_at);
    }

    public function test_renewal_notice_after_trial_or_plan_ends(): void
    {
        $c = $this->customer(['ai_allowance' => 5]);
        $this->assertSame([], RenewalNotices::for($c['account']));
        Subscription::whereKey($c['subscription']->id)->update(['expires_at' => now()->subDay(), 'status' => 'expired']);
        $notices = RenewalNotices::for($c['account']->fresh());
        $this->assertSame('Renew now', $notices[0]['action'] ?? null);
        $this->actingAs($c['user'])->get(route('dashboard'))->assertSee('Renew now');
    }
}
