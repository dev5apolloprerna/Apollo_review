<?php

namespace Tests\Feature;

use App\Models\FeedbackSession;
use App\Models\Question;
use App\Services\PublicReviewService;
use App\Support\RatingFlow;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RatingFlowTest extends TestCase
{
    /** Customer fixture + two follow-ups: a required "what went wrong" for poor, an optional "what did you like" for good. */
    private function withFollowUps(): array
    {
        $c = $this->customer();
        $vid = $c['campaign']->active_questionnaire_version_id;
        $c['poorQ'] = Question::create(['questionnaire_version_id' => $vid, 'title' => 'What went wrong?', 'type' => 'multi_select',
            'options' => ['Waiting time', 'Staff behaviour'], 'is_required' => true, 'show_for' => ['poor'], 'sort_order' => 3]);
        $c['goodQ'] = Question::create(['questionnaire_version_id' => $vid, 'title' => 'What did you like?', 'type' => 'single_select',
            'options' => ['Staff', 'Quality'], 'show_for' => ['good'], 'sort_order' => 4]);
        $c['rating'] = $c['campaign']->activeVersion->questions->firstWhere('type', 'star_rating');

        return $c;
    }

    public function test_buckets_follow_the_scale(): void
    {
        $this->assertSame(['poor', 'poor', 'average', 'good', 'good'], array_map(fn ($v) => RatingFlow::bucket($v, 5), range(1, 5)));
        $this->assertSame('poor', RatingFlow::bucket(4, 10));
        $this->assertSame('average', RatingFlow::bucket(6, 10));
        $this->assertSame('good', RatingFlow::bucket(7, 10));
        $this->assertSame('1–2★', RatingFlow::rangeLabel('poor'));
        $this->assertNull(RatingFlow::normaliseShowFor(['poor', 'average', 'good']));
        $this->assertSame(['poor'], RatingFlow::normaliseShowFor(['poor', 'bogus']));
    }

    public function test_poor_rating_asks_poor_follow_up_and_ignores_good_one(): void
    {
        $c = $this->withFollowUps();
        $svc = app(PublicReviewService::class);
        $s = $svc->start($c['campaign'], 'en', null, '10.0.0.1');
        $svc->submit($s, [
            $c['rating']->id => 2,
            $c['poorQ']->id => ['value' => ['Waiting time']],
            $c['goodQ']->id => ['value' => 'Staff'], // not asked to a poor rating: must be ignored
        ], null);

        $s = $s->fresh();
        $this->assertSame([2, 5, 'poor'], [$s->overall_rating, $s->overall_rating_max, $s->rating_bucket]);
        $this->assertTrue($s->answers()->where('question_id', $c['poorQ']->id)->exists());
        $this->assertFalse($s->answers()->where('question_id', $c['goodQ']->id)->exists());
    }

    public function test_nested_multi_select_answers_do_not_crash(): void
    {
        $c = $this->withFollowUps();
        $svc = app(PublicReviewService::class);
        $s = $svc->start($c['campaign'], 'en', null, '10.0.0.9');
        $svc->submit($s, [
            $c['rating']->id => ['value' => 2, 'other' => null],
            $c['poorQ']->id => ['value' => [['Waiting time'], 'Staff behaviour', 'Staff behaviour'], 'other' => null],
        ], 'nice service');
        $answer = $s->fresh()->answers()->where('question_id', $c['poorQ']->id)->first();
        $this->assertSame(['Waiting time', 'Staff behaviour'], $answer->value);
    }

    public function test_required_poor_question_is_enforced_only_for_poor_ratings(): void
    {
        $c = $this->withFollowUps();
        $svc = app(PublicReviewService::class);

        $good = $svc->start($c['campaign'], 'en', null, '10.0.0.2');
        $svc->submit($good, [$c['rating']->id => 5], null); // poor question not asked → not required
        $this->assertSame('good', $good->fresh()->rating_bucket);

        $poor = $svc->start($c['campaign'], 'en', null, '10.0.0.3');
        $this->expectException(ValidationException::class);
        $svc->submit($poor, [$c['rating']->id => 1], null);
    }

    public function test_public_page_receives_show_for(): void
    {
        $c = $this->withFollowUps();
        $this->get($c['campaign']->publicUrl())->assertOk()->assertSee('show_for', false);
    }

    public function test_customer_can_add_recommended_follow_ups_and_set_show_for(): void
    {
        $c = $this->customer();
        $this->actingAs($c['user'])->post(route('questionnaire.rating-flow', $c['campaign']))->assertRedirect();
        $draft = $c['campaign']->fresh()->draftVersion();
        $this->assertSame(4, $draft->questions()->whereNotNull('show_for')->count());

        // Running it twice does not duplicate
        $this->actingAs($c['user'])->post(route('questionnaire.rating-flow', $c['campaign']));
        $this->assertSame(4, $draft->questions()->whereNotNull('show_for')->count());

        $this->actingAs($c['user'])->post(route('questions.store', $c['campaign']), [
            'title' => 'Would you visit again?', 'type' => 'yes_no', 'show_for' => ['average'], 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(['average'], $draft->questions()->where('title', 'Would you visit again?')->first()->show_for);

        $this->actingAs($c['user'])->get(route('questionnaire.index'))->assertRedirect(route('questionnaire.edit', $c['campaign']));
        $this->actingAs($c['user'])->get(route('questionnaire.edit', $c['campaign']))->assertOk()->assertSee('Rating-based questions');
    }

    public function test_feedback_pages_for_business_and_admin(): void
    {
        $c = $this->withFollowUps();
        $svc = app(PublicReviewService::class);
        $s = $svc->start($c['campaign'], 'en', null, '10.0.0.4');
        $svc->submit($s, [$c['rating']->id => 1, $c['poorQ']->id => ['value' => ['Staff behaviour']]], 'Rude reception');
        $s = FeedbackSession::find($s->id);

        $this->actingAs($c['user'])->get(route('feedback.index', ['rating' => 'poor']))->assertOk()->assertSee('Front desk');
        $this->actingAs($c['user'])->get(route('feedback.show', $s))->assertOk()->assertSee('Rude reception')->assertSee('Staff behaviour');

        $this->actingAsAdmin();
        $this->get(route('admin.feedback.index', ['account' => $c['account']->id]))->assertOk()->assertSee('Front desk');
        $this->get(route('admin.feedback.show', $s))->assertOk()->assertSee('Rude reception');
        $this->get(route('admin.customers.show', $c['account']))->assertOk()->assertSee('Latest feedback')->assertSee('Smile Dental');
    }
}
