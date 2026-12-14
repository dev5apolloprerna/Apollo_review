<?php

namespace Tests\Feature;

use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\Question;
use App\Services\PublicReviewService;
use Tests\TestCase;

class DeleteAndAnswerToleranceTest extends TestCase
{
    /* ---------------- "Choose a valid option." fix ---------------- */

    public function test_option_with_stray_spaces_or_case_difference_is_accepted(): void
    {
        $c = $this->customer();
        $vid = $c['campaign']->active_questionnaire_version_id;
        // Stored with odd whitespace (as AI / copy-paste can produce), the browser sends a trimmed value.
        $q = Question::create(['questionnaire_version_id' => $vid, 'title' => 'Service?', 'type' => 'single_select',
            'options' => ["Very\u{00A0}good ", 'Bad'], 'is_required' => true, 'sort_order' => 3]);
        $rating = $c['campaign']->activeVersion->questions->firstWhere('type', 'star_rating');

        $svc = app(PublicReviewService::class);
        $s = $svc->start($c['campaign'], 'en', null, '10.9.0.1');
        $svc->submit($s, [$rating->id => 5, $q->id => ['value' => 'very good']], null);

        $this->assertSame("Very\u{00A0}good ", $s->fresh()->answers()->where('question_id', $q->id)->first()->value);
    }

    public function test_unknown_option_never_blocks_the_customer(): void
    {
        $c = $this->customer();
        $q = $c['campaign']->activeVersion->questions->firstWhere('type', 'single_select');
        $rating = $c['campaign']->activeVersion->questions->firstWhere('type', 'star_rating');

        $sid = $this->postJson(route('qr.start', $c['campaign']->public_id))->assertOk()->json('session');

        // Value from a stale/cached page, and "Other" with no text: both used to return "Choose a valid option."
        $this->postJson(route('qr.submit', [$c['campaign']->public_id, $sid]), ['answers' => [
            $rating->id => ['value' => 4], $q->id => ['value' => 'Old option that was renamed'],
        ]])->assertOk();

        $answer = \App\Models\FeedbackSession::where('uuid', $sid)->first()->answers()->where('question_id', $q->id)->first();
        $this->assertSame('Other', $answer->value);
        $this->assertSame('Old option that was renamed', $answer->other_text);

        // A repeated submit (lost response, double tap) is not an error.
        $this->postJson(route('qr.submit', [$c['campaign']->public_id, $sid]), ['answers' => [$rating->id => ['value' => 4]]])->assertOk();
    }

    public function test_public_page_is_not_cacheable(): void
    {
        $c = $this->customer();
        $this->get($c['campaign']->fresh()->publicUrl())->assertOk()->assertHeader('Pragma', 'no-cache');
    }

    /* ---------------- Delete business profile ---------------- */

    public function test_customer_can_delete_a_business_profile_after_typing_its_name(): void
    {
        $c = $this->customer();
        $this->actingAs($c['user'])->delete(route('profiles.destroy', $c['profile']), ['confirm_name' => 'wrong'])->assertSessionHasErrors('confirm_name');
        $this->assertNotNull(BusinessProfile::find($c['profile']->id));

        $url = $c['campaign']->fresh()->publicUrl();
        $this->actingAs($c['user'])->delete(route('profiles.destroy', $c['profile']), ['confirm_name' => 'smile dental'])->assertRedirect(route('profiles.index'));

        $this->assertDatabaseMissing('business_profiles', ['id' => $c['profile']->id]);
        $this->assertDatabaseMissing('review_campaigns', ['id' => $c['campaign']->id]);
        $this->actingAs($c['user'])->get(route('profiles.index'))->assertOk()->assertSee('No business profile yet.');
        // Old printed QR shows a friendly "no longer active" page.
        $this->get($url)->assertNotFound()->assertSee('This QR code is no longer active');
        // The name can be reused for a new profile.
        $this->assertSame('smile-dental', BusinessProfile::create(['business_account_id' => $c['account']->id, 'name' => 'Smile Dental'])->slug);
    }

    public function test_deleting_a_profile_removes_all_its_review_data_but_keeps_invoices(): void
    {
        $c = $this->customer();
        $other = $this->customer();
        $svc = app(PublicReviewService::class);
        foreach ([$c, $other] as $x) {
            $q = $x['campaign']->activeVersion->questions;
            $s = $svc->start($x['campaign'], 'en', null, '10.1.1.'.random_int(1, 200));
            $svc->submit($s, [$q[0]->id => 5, $q[1]->id => 'Helpful'], 'Nice', null, 'Rahul Shah');
            \App\Models\ReviewDraft::create(['feedback_session_id' => $s->id, 'content' => 'Great.', 'language' => 'en', 'attempt' => 1]);
        }
        $sub = \App\Models\Subscription::where('review_campaign_id', $c['campaign']->id)->first();
        $versionIds = $c['campaign']->versions()->pluck('id');

        app(\App\Services\BusinessDeletionService::class)->deleteProfile($c['profile'], 'test');

        $this->assertDatabaseMissing('business_profiles', ['id' => $c['profile']->id]);
        $this->assertDatabaseMissing('review_campaigns', ['id' => $c['campaign']->id]);
        $this->assertSame(0, \App\Models\FeedbackSession::where('review_campaign_id', $c['campaign']->id)->count());
        $this->assertSame(0, \App\Models\ReviewEvent::where('review_campaign_id', $c['campaign']->id)->count());
        $this->assertSame(0, Question::whereIn('questionnaire_version_id', $versionIds)->count());
        $this->assertSame(0, \App\Models\ProductService::where('business_profile_id', $c['profile']->id)->count());
        // The other customer's data is untouched.
        $this->assertSame(1, \App\Models\FeedbackSession::where('review_campaign_id', $other['campaign']->id)->count());
        $this->assertTrue(\App\Models\FeedbackAnswer::count() > 0);
        $this->assertSame(1, \App\Models\ReviewDraft::count());
        // Financial records stay; their subscription is cancelled and no longer points at the deleted QR.
        if ($sub) {
            $this->assertSame('cancelled', $sub->fresh()->status);
            $this->assertNull($sub->fresh()->review_campaign_id);
        }
    }

    public function test_customer_cannot_delete_someone_elses_profile(): void
    {
        $a = $this->customer();
        $b = $this->customer();
        $this->actingAs($a['user'])->delete(route('profiles.destroy', $b['profile']), ['confirm_name' => 'Smile Dental'])->assertNotFound();
        $this->assertNotNull(BusinessProfile::find($b['profile']->id));
    }

    /* ---------------- Delete customer (admin) ---------------- */

    public function test_admin_can_delete_a_customer(): void
    {
        $c = $this->customer();
        $name = $c['account']->name;
        $email = $c['user']->email;
        $this->actingAsAdmin();

        $this->delete(route('admin.customers.destroy', $c['account']), ['reason' => 'test', 'confirm_name' => 'nope'])->assertSessionHasErrors('confirm_name');
        $this->delete(route('admin.customers.destroy', $c['account']), ['reason' => 'Requested by owner', 'confirm_name' => $name])
            ->assertRedirect(route('admin.customers.index'));

        $account = BusinessAccount::find($c['account']->id);
        $this->assertSame('deleted', $account->status);
        $this->assertDatabaseMissing('business_profiles', ['id' => $c['profile']->id]);
        $this->assertNotSame($email, $c['user']->fresh()->email);
        $this->get(route('admin.customers.index'))->assertOk()->assertDontSee($email);
        $this->get(route('admin.customers.index', ['status' => 'deleted']))->assertOk()->assertSee($name);
    }

    public function test_admin_can_delete_one_business_profile(): void
    {
        $c = $this->customer();
        $this->actingAsAdmin();
        $this->delete(route('admin.profiles.destroy', $c['profile']), ['reason' => 'Duplicate'])->assertRedirect(route('admin.customers.show', $c['account']->id));
        $this->assertDatabaseMissing('business_profiles', ['id' => $c['profile']->id]);
        $this->assertSame('active', $c['account']->fresh()->status);
    }
}
