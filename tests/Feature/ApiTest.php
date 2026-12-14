<?php

namespace Tests\Feature;

use App\Models\BusinessApiKey;
use App\Models\Question;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiTest extends TestCase
{
    private function base($c): string
    {
        return '/api/v1/review/'.$c['campaign']->public_id;
    }

    public function test_public_review_flow_end_to_end(): void
    {
        Http::fake(['api.openai.com/*' => Http::response([
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['option_1' => 'Quick cleaning, but I waited a while.', 'option_2' => 'The cleaning itself was quick and done well, though I had to wait a while before my turn.'])]]]],
            'usage' => ['input_tokens' => 300, 'output_tokens' => 60],
        ])]);
        $c = $this->customer(['ai_allowance' => 10]);
        $poorQ = Question::create(['questionnaire_version_id' => $c['campaign']->active_questionnaire_version_id, 'title' => 'What went wrong?',
            'type' => 'single_select', 'options' => ['Waiting time', 'Staff'], 'is_required' => true, 'show_for' => ['poor'], 'sort_order' => 3]);
        $rating = $c['campaign']->activeVersion->questions->firstWhere('type', 'star_rating');

        $show = $this->getJson($this->base($c))->assertOk()
            ->assertJsonPath('data.collecting', true)
            ->assertJsonPath('data.rating_flow.rating_question_id', $rating->id)
            ->assertJsonPath('data.rating_flow.groups.poor.values', [1, 2]);
        $this->assertSame(['poor'], collect($show->json('data.questions'))->firstWhere('id', $poorQ->id)['show_for']);

        $sid = $this->postJson($this->base($c).'/sessions', ['language' => 'en'])->assertCreated()->json('data.session_id');

        // Poor rating without the required poor follow-up → 422
        $this->postJson($this->base($c)."/sessions/{$sid}/answers", ['answers' => [$rating->id => 2]])->assertStatus(422);

        $this->postJson($this->base($c)."/sessions/{$sid}/answers", ['answers' => [$rating->id => 2, $poorQ->id => 'Waiting time'], 'comments' => 'Long wait'])
            ->assertOk()->assertJsonPath('data.rating.group', 'poor');

        $this->postJson($this->base($c)."/sessions/{$sid}/generate", ['request_id' => 'r1'])->assertOk()->assertJsonPath('ok', true);
        $this->postJson($this->base($c)."/sessions/{$sid}/events", ['type' => 'copied'])->assertOk();
        $this->postJson($this->base($c)."/sessions/{$sid}/google")->assertOk()->assertJsonPath('data.url', 'https://g.page/r/test/review');
    }

    public function test_unknown_campaign_and_session_return_json_404(): void
    {
        $this->getJson('/api/v1/review/does-not-exist')->assertNotFound();
        $c = $this->customer();
        $this->postJson($this->base($c).'/sessions/00000000-0000-0000-0000-000000000000/answers', ['answers' => []])->assertNotFound();
    }

    public function test_business_api_requires_a_valid_key_and_is_scoped(): void
    {
        $this->getJson('/api/v1/business/me')->assertUnauthorized();
        $this->getJson('/api/v1/business/me', ['Authorization' => 'Bearer ar_live_wrong'])->assertUnauthorized();

        $c = $this->customer(['ai_allowance' => 10]);
        $other = $this->customer();
        [$key, $plain] = BusinessApiKey::issue($c['account'], 'CRM');
        $h = ['Authorization' => "Bearer {$plain}"];

        $sid = $this->postJson($this->base($c).'/sessions')->json('data.session_id');
        $rating = $c['campaign']->activeVersion->questions->firstWhere('type', 'star_rating');
        $this->postJson($this->base($c)."/sessions/{$sid}/answers", ['answers' => [$rating->id => 5]])->assertOk();
        $otherSid = $this->postJson($this->base($other).'/sessions')->json('data.session_id');

        $this->getJson('/api/v1/business/me', $h)->assertOk()->assertJsonPath('data.id', $c['account']->id);
        $this->getJson('/api/v1/business/campaigns', ['X-Api-Key' => $plain])->assertOk()->assertJsonPath('data.0.public_id', $c['campaign']->public_id);
        $this->getJson('/api/v1/business/profiles', $h)->assertOk()->assertJsonPath('data.0.name', 'Smile Dental');
        $this->getJson('/api/v1/business/feedback?rating=good', $h)->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.rating.value', 5);
        $this->getJson('/api/v1/business/feedback?rating=poor', $h)->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/v1/business/feedback/{$sid}", $h)->assertOk()->assertJsonPath('data.id', $sid);
        $this->getJson("/api/v1/business/feedback/{$otherSid}", $h)->assertNotFound(); // another business's data
        $this->getJson('/api/v1/business/summary', $h)->assertOk()->assertJsonPath('data.feedback_received', 1)->assertJsonPath('data.ratings.good', 1);

        $key->forceFill(['revoked_at' => now()])->save();
        $this->getJson('/api/v1/business/me', $h)->assertUnauthorized();
    }

    public function test_business_can_create_and_revoke_keys_in_panel(): void
    {
        $c = $this->customer();
        $this->actingAs($c['user'])->post(route('api-keys.store'), ['name' => 'My CRM'])->assertRedirect(route('api-keys.index'))->assertSessionHas('new_api_key');
        $key = BusinessApiKey::where('business_account_id', $c['account']->id)->firstOrFail();
        $this->actingAs($c['user'])->get(route('api-keys.index'))->assertOk()->assertSee('My CRM')->assertSee($key->prefix);
        $this->actingAs($c['user'])->delete(route('api-keys.destroy', $key))->assertRedirect();
        $this->assertNotNull($key->fresh()->revoked_at);
        $this->get(route('api.docs'))->assertOk()->assertSee('Review flow API');
    }
}
