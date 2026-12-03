<?php

namespace Tests\Feature;

use App\Models\ResellerCustomerAssignment;
use App\Services\PublicReviewService;
use Tests\TestCase;

/** Review (feedback) list + detail pages under Admin, Reseller and Business logins, with the right data restrictions. */
class ReviewPagesAccessTest extends TestCase
{
    private function feedback(array $c, string $review = 'A long review text that keeps going and going about the dental cleaning, the friendly staff, the very clean clinic and the fair price.')
    {
        $svc = app(PublicReviewService::class);
        $s = $svc->start($c['campaign'], 'en', null, '10.7.'.random_int(1, 250).'.1');
        $svc->submit($s, [$c['campaign']->activeVersion->questions[0]->id => 5], null);
        $s->forceFill(['review_text' => $review])->save();

        return $s->fresh();
    }

    private function resellerFor(array $c): array
    {
        [$r, $ru] = $this->reseller();
        ResellerCustomerAssignment::create(['reseller_id' => $r->id, 'business_account_id' => $c['account']->id, 'source' => 'admin', 'attributed_at' => now(), 'is_current' => true]);
        $c['account']->forceFill(['reseller_access_allowed' => true])->save();

        return [$r, $ru];
    }

    public function test_reseller_can_open_review_list_and_details(): void
    {
        $c = $this->customer();
        $s = $this->feedback($c);
        [, $ru] = $this->resellerFor($c);

        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.feedback', $c['account']->id))
            ->assertOk()->assertSee('Read more')->assertSee(route('reseller.customers.feedback.show', [$c['account']->id, $s->uuid]), false);
        // New links (UUID) and old bookmarked links (numeric id, e.g. /feedback/46) both work.
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.feedback.show', [$c['account']->id, $s->uuid]))->assertOk()->assertSee('dental cleaning');
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.feedback.show', [$c['account']->id, $s->id]))->assertOk();
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.setup', $c['account']->id))->assertOk()->assertSee($s->uuid, false);
    }

    public function test_reseller_cannot_open_feedback_of_another_customer(): void
    {
        $mine = $this->customer();
        [, $ru] = $this->resellerFor($mine);
        $other = $this->customer();
        $foreign = $this->feedback($other);

        // Through my own customer's URL: the session is not one of that customer's campaigns.
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.feedback.show', [$mine['account']->id, $foreign->uuid]))->assertNotFound();
        // Through the other customer's URL: not my customer.
        $this->actingAs($ru, 'reseller')->get(route('reseller.customers.feedback', $other['account']->id))->assertNotFound();
    }

    public function test_admin_and_business_review_pages_still_work(): void
    {
        $c = $this->customer();
        $s = $this->feedback($c);
        $this->actingAsAdmin()->get(route('admin.feedback.index'))->assertOk()->assertSee('Read more');
        $this->actingAsAdmin()->get(route('admin.feedback.show', $s))->assertOk();
        $this->actingAsAdmin()->get(route('admin.customers.show', $c['account']))->assertOk();
        $this->actingAsAdmin()->get(route('admin.profiles.index'))->assertOk()->assertSee('Smile Dental');

        $this->actingAs($c['user'])->get(route('feedback.index'))->assertOk()->assertSee('Read more');
        $this->actingAs($c['user'])->get(route('feedback.show', $s))->assertOk();
        $this->actingAs($c['user'])->get(route('feedback.drafts'))->assertOk();
    }

    public function test_short_text_is_not_truncated(): void
    {
        $html = (string) \App\View\Cells::text('Great service', 90);
        $this->assertStringContainsString('Great service', $html);
        $this->assertStringNotContainsString('Read more', $html);
        $long = (string) \App\View\Cells::text(str_repeat('word ', 40), 30);
        $this->assertStringContainsString('...', $long);
        $this->assertStringContainsString('Read more', $long);
    }
}
