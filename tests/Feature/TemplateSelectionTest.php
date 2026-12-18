<?php

namespace Tests\Feature;

use App\Models\BusinessProfile;
use App\Models\Industry;
use App\Models\QuestionTemplate;
use App\Models\ReviewCampaign;
use App\Services\Questionnaire\QuestionnaireService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Automatic selection of the default review template from the business's industry, category and services. */
class TemplateSelectionTest extends TestCase
{
    private function industry(string $name = 'Dental Clinic'): Industry
    {
        return Industry::create(['name' => $name, 'slug' => \Illuminate\Support\Str::slug($name).'-'.uniqid(), 'category' => 'Healthcare', 'is_active' => true]);
    }

    private function template(array $attrs = []): QuestionTemplate
    {
        return QuestionTemplate::create($attrs + [
            'name' => 'Template '.uniqid(), 'version' => 1, 'language' => 'en', 'is_active' => true, 'is_default' => true,
            'questions' => [
                ['question' => 'What did you like?', 'type' => 'multi_select', 'options' => ['Staff', 'Speed'], 'show_for' => ['good']],
                ['question' => 'What could be better?', 'type' => 'multi_select', 'options' => ['Waiting', 'Price'], 'show_for' => ['average']],
                ['question' => 'What went wrong?', 'type' => 'multi_select', 'options' => ['Waiting', 'Staff'], 'show_for' => ['poor']],
            ],
        ]);
    }

    private function newProfile(array $c, array $data): BusinessProfile
    {
        $this->actingAs($c['user'])->post(route('profiles.store'), $data + ['name' => 'Branch '.uniqid(), 'preferred_language' => 'en'])->assertSessionHasNoErrors();

        return $c['account']->profiles()->latest('id')->first();
    }

    private function draftOf(BusinessProfile $p)
    {
        return $p->campaigns()->first()->draftVersion()->load('questions');
    }

    public function test_new_profile_gets_its_industry_default_template_automatically(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $industry = $this->industry();
        $t = $this->template(['industry_id' => $industry->id]);

        $draft = $this->draftOf($this->newProfile($c, ['industry_id' => $industry->id]));

        $this->assertSame($t->id, (int) $draft->question_template_id);
        $this->assertSame('auto', $draft->template_mode);
        $this->assertSame(QuestionnaireService::RATING_QUESTION, $draft->questions->first()->title); // rating question added first
        $this->assertSame(4, $draft->questions->count());
        $this->assertSame([], QuestionnaireService::coverage($draft->questions)['missing']); // publishable as is
    }

    public function test_no_default_template_leaves_selection_to_the_user(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $industry = $this->industry('Car Service');
        $this->template(['industry_id' => $industry->id, 'is_default' => false]); // available, but not a default

        $p = $this->newProfile($c, ['industry_id' => $industry->id]);
        $draft = $this->draftOf($p);
        $this->assertNull($draft->question_template_id);
        $this->assertTrue($draft->questions->isEmpty());

        $this->actingAs($c['user'])->get(route('questionnaire.edit', $p->campaigns()->first()))
            ->assertOk()->assertSee('No default question template')->assertSee('Apply template');
    }

    public function test_service_specific_default_is_picked_when_the_service_is_added(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $industry = $this->industry();
        $general = $this->template(['industry_id' => $industry->id]);
        $rootCanal = $this->template(['industry_id' => $industry->id, 'services' => ['Root Canal']]);

        $p = $this->newProfile($c, ['industry_id' => $industry->id]);
        $this->assertSame($general->id, (int) $this->draftOf($p)->question_template_id);

        $this->actingAs($c['user'])->post(route('profiles.items.store', $p), ['name' => 'root canal', 'type' => 'service'])->assertSessionHasNoErrors();
        $this->assertSame($rootCanal->id, (int) $this->draftOf($p)->question_template_id);
    }

    public function test_edited_questions_are_never_replaced_automatically(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $industry = $this->industry();
        $this->template(['industry_id' => $industry->id]);
        $other = $this->industry('Salon');
        $this->template(['industry_id' => $other->id]);

        $p = $this->newProfile($c, ['industry_id' => $industry->id]);
        $campaign = $p->campaigns()->first();
        $q = $this->draftOf($p)->questions->last();
        $this->actingAs($c['user'])->delete(route('questions.destroy', [$campaign, $q]))->assertSessionHasNoErrors();
        $this->assertSame('manual', $this->draftOf($p)->template_mode);

        $this->actingAs($c['user'])->put(route('profiles.update', $p), ['name' => $p->name, 'industry_id' => $other->id, 'preferred_language' => 'en'])->assertSessionHasNoErrors();
        $draft = $this->draftOf($p);
        $this->assertSame(3, $draft->questions->count()); // the user's edited questions are kept
        $this->assertSame('manual', $draft->template_mode);
    }

    public function test_untouched_default_follows_an_industry_change(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $dental = $this->industry();
        $this->template(['industry_id' => $dental->id]);
        $salon = $this->industry('Salon');
        $salonTemplate = $this->template(['industry_id' => $salon->id]);
        $none = $this->industry('Gym');

        $p = $this->newProfile($c, ['industry_id' => $dental->id]);
        $this->actingAs($c['user'])->put(route('profiles.update', $p), ['name' => $p->name, 'industry_id' => $salon->id, 'preferred_language' => 'en']);
        $this->assertSame($salonTemplate->id, (int) $this->draftOf($p)->question_template_id);

        // No default for the new industry: the untouched automatic questions are cleared so the user chooses.
        $this->actingAs($c['user'])->put(route('profiles.update', $p), ['name' => $p->name, 'industry_id' => $none->id, 'preferred_language' => 'en']);
        $draft = $this->draftOf($p);
        $this->assertNull($draft->question_template_id);
        $this->assertTrue($draft->questions->isEmpty());
    }

    public function test_published_questionnaires_of_existing_customers_are_never_changed(): void
    {
        $c = $this->customer(['ai_allowance' => 10]); // live, published questionnaire
        $industry = $this->industry();
        $this->template(['industry_id' => $industry->id]);
        $before = $c['campaign']->activeVersion->questions()->pluck('title')->all();

        $this->actingAs($c['user'])->put(route('profiles.update', $c['profile']), ['name' => 'Smile Dental', 'industry_id' => $industry->id, 'preferred_language' => 'en'])->assertSessionHasNoErrors();
        $this->actingAs($c['user'])->get(route('questionnaire.edit', $c['campaign']))->assertOk();

        $campaign = $c['campaign']->fresh();
        $this->assertSame($before, $campaign->activeVersion->questions()->pluck('title')->all());
        $this->assertNotSame('auto', $campaign->draftVersion()->template_mode);
    }

    public function test_existing_campaign_with_empty_questionnaire_gets_default_when_opened(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $industry = $this->industry();
        $t = $this->template(['industry_id' => $industry->id]);
        $p = $this->newProfile($c, []); // no industry yet → nothing applied
        $campaign = $p->campaigns()->first();
        $this->assertTrue($this->draftOf($p)->questions->isEmpty());

        $p->forceFill(['industry_id' => $industry->id])->save(); // e.g. set by an import / admin, no refresh
        $this->actingAs($c['user'])->get(route('questionnaire.edit', $campaign))->assertOk()->assertSee('applied automatically');
        $this->assertSame($t->id, (int) $this->draftOf($p)->question_template_id);
    }

    public function test_templates_of_other_industries_cannot_be_applied(): void
    {
        $c = $this->customer(['ai_allowance' => 10]);
        $foreign = $this->template(['industry_id' => $this->industry('Hotel')->id, 'is_default' => false]);

        $this->actingAs($c['user'])->post(route('questionnaire.template', $c['campaign']), ['template_id' => $foreign->id])->assertNotFound();
    }

    public function test_ai_generation_uses_the_template_as_reference(): void
    {
        config(['services.openai.key' => 'sk-test']);
        $questions = collect(['good', 'average', 'poor'])->flatMap(fn ($g) => collect([1, 2, 3])->map(fn ($n) => ['rating_group' => $g, 'question' => "Q {$g} {$n}", 'type' => 'multi_select', 'options' => ['A', 'B'], 'required' => false, 'allow_other' => true]))->all();
        Http::fake(['*' => Http::response([
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['industry' => 'Dental', 'questions' => $questions])]]]],
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ])]);
        $c = $this->customer(['ai_allowance' => 10]);
        $industry = $this->industry();
        $this->template(['industry_id' => $industry->id]);
        $p = $this->newProfile($c, ['industry_id' => $industry->id]);

        $this->actingAs($c['user'])->post(route('questionnaire.generate', $p->campaigns()->first()), ['count' => 3])->assertSessionHasNoErrors();

        Http::assertSent(fn ($req) => str_contains(json_encode($req->data()), 'reference_questions') && str_contains(json_encode($req->data()), 'What did you like?'));
        $draft = $this->draftOf($p);
        $this->assertSame('manual', $draft->template_mode);
        $this->assertSame(10, $draft->questions->count());
    }

    public function test_admin_marking_a_default_unmarks_the_previous_one_in_the_same_scope(): void
    {
        $industry = $this->industry();
        $old = $this->template(['industry_id' => $industry->id]);
        $this->actingAsAdmin()->post(route('admin.resources.store', 'question_templates'), [
            'name' => 'Dental v2', 'industry_id' => $industry->id, 'version' => 2, 'language' => 'en', 'is_default' => 1, 'is_active' => 1,
            'questions' => json_encode($old->questions),
        ])->assertSessionHasNoErrors();

        $this->assertFalse($old->fresh()->is_default);
        $this->assertTrue(QuestionTemplate::where('name', 'Dental v2')->value('is_default'));
    }
}
