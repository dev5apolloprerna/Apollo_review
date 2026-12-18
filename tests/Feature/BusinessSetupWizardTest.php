<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\FeedbackSession;
use App\Models\Industry;
use App\Models\QuestionTemplate;
use App\Models\User;
use App\Services\Ai\ReviewGenerator;
use App\Services\PublicReviewService;
use App\Services\Questionnaire\RecommendedQuestions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Step-by-step setup wizard (first business + additional businesses), question management, AI review style. */
class BusinessSetupWizardTest extends TestCase
{
    public function test_first_setup_is_prefilled_with_signup_details_and_has_a_side_menu(): void
    {
        $user = User::factory()->owner()->create(['mobile' => '9876543210']);
        $user->businessAccount->forceFill(['onboarded_at' => null, 'name' => 'Sunrise Cafe'])->save();

        $this->actingAs($user)->get(route('onboarding.show', 1))->assertOk()
            ->assertSee('value="Sunrise Cafe"', false)
            ->assertSee('value="9876543210"', false)
            ->assertSee('Manage questions')         // side menu lists every step
            ->assertSee('Preview &amp; activate', false);
    }

    public function test_add_another_business_uses_the_same_wizard_end_to_end(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $industry = Industry::where('slug', 'restaurants')->first();

        // "+ Add another business" opens the wizard. Description, City, State and PIN code are no longer asked (18 Dec 2026).
        $this->actingAs($c['user'])->get(route('profiles.create'))->assertRedirect(route('business.setup.create'));
        $this->actingAs($c['user'])->get(route('business.setup.create'))->assertOk()->assertDontSee('name="city"', false)
            ->assertDontSee('name="state"', false)->assertDontSee('name="description"', false)->assertSee('Business information');

        // 1. Business information, with products & services on the same step (18 Dec 2026)
        $this->actingAs($c['user'])->get(route('business.setup.create'))->assertSee('Products &amp; services', false)->assertSee('Step 1 of 5');
        $this->post(route('business.setup.store-new'), ['name' => 'Spice Garden', 'industry_id' => $industry->id, 'preferred_language' => 'en', 'items' => []])
            ->assertSessionHasErrors('items');
        $this->assertSame(0, BusinessProfile::where('name', 'Spice Garden')->count());
        $r = $this->actingAs($c['user'])->post(route('business.setup.store-new'), [
            'name' => 'Spice Garden', 'industry_id' => $industry->id, 'category' => 'North Indian restaurant', 'preferred_language' => 'en',
            'items' => [['name' => 'Dine-in', 'type' => 'service'], ['name' => 'Home Delivery', 'type' => 'service']],
        ]);
        $profile = BusinessProfile::where('name', 'Spice Garden')->firstOrFail();
        $r->assertRedirect(route('business.setup.show', [$profile, 3]));
        $this->assertSame(['Dine-in', 'Home Delivery'], $profile->productsServices()->orderBy('sort_order')->pluck('name')->all());

        // Cannot skip ahead; the old step 2 link opens step 1.
        $this->actingAs($c['user'])->get(route('business.setup.show', [$profile, 5]))->assertRedirect(route('business.setup.show', [$profile, 3]));
        $this->actingAs($c['user'])->get(route('business.setup.show', [$profile, 2]))->assertRedirect(route('business.setup.show', [$profile, 1]));
        $this->actingAs($c['user'])->get(route('business.setup.show', [$profile, 1]))->assertOk()->assertSee('Home Delivery');

        // 3. Google link → its own QR campaign
        $this->actingAs($c['user'])->post(route('business.setup.store', [$profile, 3]), ['google_review_url' => 'https://g.page/r/spice/review'])
            ->assertRedirect(route('business.setup.show', [$profile, 4]));
        $campaign = $profile->campaigns()->firstOrFail();

        // 4. Choose questions: the template note is shown; choosing a template goes to "Manage questions".
        $template = QuestionTemplate::where('industry_id', $industry->id)->firstOrFail();
        $this->actingAs($c['user'])->get(route('business.setup.show', [$profile, 4]))->assertOk()
            ->assertSee('These are template generated questions. You can manage the questions in the next section.')
            ->assertDontSee('Open full question editor');
        $this->actingAs($c['user'])->post(route('business.setup.store', [$profile, 4]), ['action' => 'template', 'template_id' => $template->id])
            ->assertRedirect(route('business.setup.show', [$profile, 5]));

        // 5. Manage questions: edit / delete / add on the same page.
        $page = $this->actingAs($c['user'])->get(route('business.setup.show', [$profile, 5]))->assertOk()->assertSee('Add a new question')->assertSee('Delete');
        $draft = $campaign->draftVersion();
        $first = $draft->questions()->where('type', '!=', 'star_rating')->orderBy('sort_order')->firstOrFail();
        $this->actingAs($c['user'])->from(route('business.setup.show', [$profile, 5]))
            ->put(route('questions.update', [$campaign, $first]), ['title' => 'What did you enjoy most?', 'type' => 'multi_select', 'options_text' => "Tasty food\nQuick service", 'show_for' => ['good'], 'is_active' => 1])
            ->assertRedirect(route('business.setup.show', [$profile, 5]));
        $this->assertSame('What did you enjoy most?', $first->fresh()->title);
        $this->actingAs($c['user'])->from(route('business.setup.show', [$profile, 5]))
            ->post(route('questions.store', $campaign), ['title' => 'Would you visit again?', 'type' => 'yes_no', 'is_active' => 1])
            ->assertRedirect(route('business.setup.show', [$profile, 5]));
        $added = $draft->questions()->where('title', 'Would you visit again?')->firstOrFail();
        $this->actingAs($c['user'])->from(route('business.setup.show', [$profile, 5]))
            ->delete(route('questions.destroy', [$campaign, $added]))->assertRedirect(route('business.setup.show', [$profile, 5]));
        $this->assertNull($added->fresh());

        // Save → published → 6. Preview & activate → back to business profiles.
        $this->actingAs($c['user'])->post(route('business.setup.store', [$profile, 5]))->assertSessionHasNoErrors()->assertRedirect(route('business.setup.show', [$profile, 6]));
        $this->assertNotNull($campaign->fresh()->active_questionnaire_version_id);
        $this->actingAs($c['user'])->get(route('business.setup.show', [$profile, 6]))->assertOk()->assertSee('Finish &amp; activate QR', false);
        $this->actingAs($c['user'])->post(route('business.setup.store', [$profile, 6]))->assertRedirect(route('profiles.index'));
    }

    public function test_manual_questions_start_with_the_star_rating(): void
    {
        $c = $this->customer();
        $profile = BusinessProfile::create(['business_account_id' => $c['account']->id, 'name' => 'Branch Two', 'city' => 'Rajkot', 'google_review_url' => 'https://g.page/r/two/review', 'custom_industry' => 'Repairs']);
        $profile->productsServices()->create(['name' => 'Repair', 'type' => 'service']);
        $this->actingAs($c['user'])->post(route('business.setup.store', [$profile, 3]), ['google_review_url' => 'https://g.page/r/two/review']);
        $campaign = $profile->campaigns()->firstOrFail();
        $campaign->draftVersion()->questions()->delete();

        $this->actingAs($c['user'])->post(route('business.setup.store', [$profile, 4]), ['action' => 'manual'])->assertRedirect(route('business.setup.show', [$profile, 5]));
        $this->assertSame(['star_rating'], $campaign->draftVersion()->questions()->pluck('type')->all());
    }

    public function test_recommended_questions_follow_the_business_category(): void
    {
        $dental = new BusinessProfile(['name' => 'Smile Dental', 'category' => 'Dental clinic']);
        $food = new BusinessProfile(['name' => 'Spice Garden', 'custom_industry' => 'Restaurant', 'category' => 'Family restaurant']);
        $garage = new BusinessProfile(['name' => 'Prime Auto', 'category' => 'Car service centre']);
        foreach ([$dental, $food, $garage] as $p) {
            $p->setRelation('productsServices', collect());
        }
        $this->assertSame('dental', RecommendedQuestions::presetKey($dental));
        $this->assertSame('restaurant', RecommendedQuestions::presetKey($food));
        $this->assertSame('automobile', RecommendedQuestions::presetKey($garage));
        $this->assertContains('Tasty food', RecommendedQuestions::for($food)[0]['options']);
        $this->assertStringContainsString('Spice Garden', RecommendedQuestions::for($food)[0]['title']);
        $this->assertNotEquals(RecommendedQuestions::for($dental)[0]['options'], RecommendedQuestions::for($food)[0]['options']);
    }

    public function test_ai_review_names_business_category_and_owner_in_natural_order(): void
    {
        Http::fake(['api.openai.com/*' => Http::response([
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                'option_1' => 'The staff at Smile Dental were really helpful during my cleaning. Thank you, Dr. Prerna!',
                'option_2' => "My cleaning at Smile Dental went smoothly.\n\nThanks to Dr. Prerna and the team.",
            ])]]]],
            'usage' => ['input_tokens' => 300, 'output_tokens' => 60],
        ])]);
        $c = $this->customer(['ai_allowance' => 10]);
        $c['profile']->update(['owner_name' => 'Dr. Prerna', 'category' => 'Dental clinic']);
        $svc = app(PublicReviewService::class);
        $q = $c['campaign']->activeVersion->questions;
        $s = $svc->start($c['campaign'], 'en', $c['item']->id, '10.2.2.2');
        $svc->submit($s, [$q[0]->id => 5, $q[1]->id => 'Helpful'], 'nothing');

        $r = $svc->generate(FeedbackSession::find($s->id), 'owner-1');
        $this->assertTrue($r['ok']);
        $this->assertStringContainsString("\n\n", $r['reviews'][1]); // paragraphs are kept
        Http::assertSent(fn ($req) => str_contains($req['input'][1]['content'], 'do NOT follow the order')
            && str_contains($req['input'][1]['content'], '"owner_or_main_person":"Dr. Prerna"')
            && str_contains($req['input'][1]['content'], '"business_category":"Dental clinic"')
            && str_contains($req['input'][1]['content'], '"extra_comments":null')
            && ! str_contains($req['input'][1]['content'], 'customer_first_name'));
    }

    public function test_owner_preview_gets_review_options_without_asking_a_name(): void
    {
        $c = $this->customer();
        $c['profile']->update(['owner_name' => 'Prerna Parekh', 'category' => 'Dental clinic']);
        $q = $c['campaign']->draftVersion()->questions()->orderBy('sort_order')->get();
        Http::fake(['api.openai.com/*' => Http::response(['error' => ['message' => 'down']], 500)]); // AI fails → suggestions
        $r = $this->actingAs($c['user'])->postJson(route('questionnaire.preview-review', $c['campaign']), ['answers' => [
            $q[0]->id => ['value' => 5], $q[1]->id => ['value' => 'Helpful'],
        ], 'item_id' => $c['item']->id])->assertOk()->json();
        $this->assertCount(2, $r['reviews']);
        $this->assertStringContainsString('Smile Dental', $r['reviews'][0]);
        $this->assertStringContainsString('Prerna Parekh', $r['reviews'][1]);
        $this->assertStringNotContainsString('– ', $r['reviews'][0]);
        $this->actingAs($c['user'])->get(route('questionnaire.preview', $c['campaign']))->assertOk()->assertDontSee('What is your name?');
    }

    public function test_fallback_suggestions_are_natural_and_skip_meaningless_answers(): void
    {
        $sel = [
            ['type' => 'multi_select', 'answer' => 'Root canal treatment, Helpful, Pricing', 'selected' => ['Root canal treatment', 'Helpful', 'Pricing'], 'question' => 'Liked?'],
            ['type' => 'long_text', 'answer' => 'Nothing', 'selected' => ['Nothing'], 'question' => 'Anything else?'],
        ];
        [$short, $long] = PublicReviewService::fallbackOptions('Smile Dental', 'Tooth Extraction', $sel, 'good', ['owner' => 'Dr. Prerna', 'category' => 'Dental clinic', 'city' => 'Surat']);
        $this->assertStringContainsString('Smile Dental', $short);
        $this->assertStringContainsString('the root canal treatment, the helpful staff and the pricing', $short.$long);
        $this->assertStringContainsString('Dr. Prerna', $long);
        $this->assertStringNotContainsString('Nothing', $short.$long);
        $this->assertFalse(ReviewGenerator::meaningful('Nothing.'));
        $this->assertTrue(ReviewGenerator::meaningful('Very clean clinic'));
    }

    public function test_business_step_asks_owner_name_prefilled_from_signup(): void
    {
        $user = User::factory()->owner()->create(['name' => 'Prerna Parekh']);
        $user->businessAccount->forceFill(['onboarded_at' => null])->save();
        $this->actingAs($user)->get(route('onboarding.show', 1))->assertOk()->assertSee('value="Prerna Parekh"', false);
    }
}
