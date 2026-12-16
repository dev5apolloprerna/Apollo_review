<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModelRate;
use App\Models\AiPromptVersion;
use App\Models\AiUsageLog;
use App\Models\Setting;
use App\Services\Ai\AiException;
use App\Services\Ai\OpenAiClient;
use App\Services\Ai\Prompts;
use App\Services\Ai\ReviewGenerator;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Admin → AI Management.
 *   "AI connection": OpenAI API key (stored ENCRYPTED, never shown again), base URL, model, AI on/off,
 *                    "Test connection" and "Generate sample review" buttons.
 *   "AI settings":   limits, review length, budgets, model pricing rates.
 *   Prompts:         versioned system prompts.
 * Uses the existing PUT /admin/ai/settings route; the hidden "section" field picks the action.
 */
class AiController extends Controller
{
    public const KEYS = [
        'ai.model' => 'string', 'ai.timeout_seconds' => 'int', 'ai.retry_limit' => 'int', 'ai.max_output_tokens' => 'int',
        'ai.max_comment_chars' => 'int', 'ai.review_length' => 'string', 'ai.regenerations_per_session' => 'int',
        'ai.question_generations_per_month' => 'int', 'ai.monthly_budget_inr' => 'decimal', 'ai.daily_alert_inr' => 'decimal', 'ai.monthly_alert_inr' => 'decimal',
        'abuse.max_sessions_per_ip_per_hour' => 'int', 'questionnaire.min_questions' => 'int', 'questionnaire.max_questions' => 'int',
        'questionnaire.default_questions' => 'int', 'questionnaire.max_text_chars' => 'int',
    ];

    /** Suggestions shown in the model field (any model id can be typed). Check OpenAI's model page for current names and prices. */
    public const MODEL_SUGGESTIONS = ['gpt-4.1-mini', 'gpt-4.1', 'gpt-4o-mini', 'gpt-4o', 'gpt-5.6'];

    public function index(OpenAiClient $client)
    {
        $key = $client->apiKey();

        return view('admin.ai', [
            'settings' => collect(self::KEYS)->except('ai.model')->mapWithKeys(fn ($t, $k) => [$k => Setting::get($k)]),
            'connection' => [
                'enabled' => $client->enabled(),
                'source' => $client->keySource(),
                'masked' => $key ? substr($key, 0, 3).'…'.substr($key, -4) : null,
                'base_url' => Setting::get('ai.base_url') ?: '',
                'effective_base_url' => $client->baseUrl(),
                'model' => Setting::get('ai.model', 'gpt-4.1-mini'),
                'last_success' => AiUsageLog::where('status', 'success')->latest()->first(),
                'last_failure' => AiUsageLog::where('status', 'failed')->latest()->first(),
            ],
            'models' => self::MODEL_SUGGESTIONS,
            'rates' => AiModelRate::latest('effective_from')->get(),
            'prompts' => AiPromptVersion::orderBy('purpose')->orderByDesc('version')->get()->groupBy('purpose'),
            'defaults' => ['question_generation' => Prompts::QUESTION_GENERATION, 'review_generation' => Prompts::REVIEW_GENERATION, 'review_reply' => Prompts::REVIEW_REPLY],
            'usage' => AiUsageLog::where('created_at', '>=', now()->subDays(30))->selectRaw("DATE(created_at) d, request_type, SUM(status='success') ok, SUM(status='failed') failed, SUM(input_tokens) i, SUM(output_tokens) o, SUM(estimated_cost_inr) cost, AVG(duration_ms) ms")
                ->groupBy('d', 'request_type')->orderByDesc('d')->get(),
            'month' => (float) AiUsageLog::where('created_at', '>=', now()->startOfMonth())->sum('estimated_cost_inr'),
        ]);
    }

    public function settings(Request $request, OpenAiClient $client, AuditLogger $audit)
    {
        return match ($request->input('section')) {
            'connection' => $this->saveConnection($request, $audit),
            'remove_key' => $this->removeKey($audit),
            'test' => $this->test($client),
            'sample' => $this->sample($client),
            default => $this->saveSettings($request),
        };
    }

    /* ---------------------------------------------------------------- AI connection */

    private function saveConnection(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'api_key' => ['nullable', 'string', 'max:300', 'regex:/^\S+$/'],
            'base_url' => ['nullable', 'url', 'max:190', 'starts_with:https://'],
            'model' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9._:\-\/]+$/'],
            'enabled' => 'boolean',
        ], ['api_key.regex' => 'The API key cannot contain spaces.', 'base_url.starts_with' => 'The base URL must start with https://']);

        if (! empty($data['api_key'])) {
            $this->storeKey($data['api_key']);
            $audit->log('ai.api_key_updated', null, null, ['key_end' => substr($data['api_key'], -4)]);
        }
        Setting::put('ai.base_url', $data['base_url'] ? rtrim($data['base_url'], '/') : '', 'ai');
        Setting::put('ai.model', $data['model'], 'ai');
        Setting::put('ai.enabled', $request->boolean('enabled'), 'ai');

        return back()->with('status', 'AI connection saved. Click “Test connection” to check it.');
    }

    /** The key is encrypted with APP_KEY before it is written; it is never shown again (only the last 4 characters). */
    private function storeKey(string $key): void
    {
        $s = Setting::firstOrNew(['key' => 'ai.openai_api_key']);
        $s->forceFill(['group' => 'ai', 'is_encrypted' => true, 'is_restricted' => true, 'value' => Crypt::encryptString(trim($key))])->save();
        Cache::forget('apollo.settings');
    }

    private function removeKey(AuditLogger $audit)
    {
        Setting::where('key', 'ai.openai_api_key')->delete();
        Cache::forget('apollo.settings');
        $audit->log('ai.api_key_removed');

        return back()->with('status', 'API key removed from Admin. (A key in .env, if any, is still used.)');
    }

    /** Smallest possible structured call: proves key, model, base URL and structured outputs all work. */
    private function test(OpenAiClient $client)
    {
        $started = microtime(true);
        try {
            $out = $client->structured('connection_test', 'You are a connection test. Reply with ok=true.', 'Return ok=true.', 'connection_test',
                ['type' => 'object', 'additionalProperties' => false, 'required' => ['ok'], 'properties' => ['ok' => ['type' => 'boolean']]]);
        } catch (AiException $e) {
            return back()->with('ai_test', ['ok' => false, 'title' => 'Connection failed', 'message' => $this->explain($e)]);
        }
        $ms = (int) ((microtime(true) - $started) * 1000);

        return back()->with('ai_test', ['ok' => ! empty($out['ok']), 'title' => 'Connection OK',
            'message' => 'Model '.Setting::get('ai.model', 'gpt-4.1-mini')." answered in {$ms} ms with structured output. AI review drafting is ready."]);
    }

    /** Two sample reviews from sample answers, using the live review prompt + style rules (1 small AI call). */
    private function sample(OpenAiClient $client)
    {
        $business = ['business_name' => 'Shree Motors', 'industry_for_vocabulary_only' => 'Car service centre', 'service_or_product_used' => 'General Service'];
        $customer = ['overall_rating' => '5 out of 5', 'rating_group' => 'good', 'overall_sentiment' => 'positive', 'questionnaire_answers' => [
            ['sequence' => 1, 'question' => 'How would you rate your overall experience?', 'answer' => '5 out of 5 stars'],
            ['sequence' => 2, 'question' => 'What did you like the most?', 'answer' => 'Quick service, Friendly staff, Transparent pricing'],
            ['sequence' => 3, 'question' => 'Was your car ready on time?', 'answer' => 'Yes'],
        ]];
        $length = ['short' => '40-60 words', 'medium' => '60-100 words', 'long' => '100-150 words'][Setting::get('ai.review_length', 'medium')] ?? '60-100 words';
        try {
            $out = $client->structured('sample_review', Prompts::get('review_generation'),
                'Instructions: '.json_encode(['review_language' => 'English', 'review_length' => $length, 'cover_every_selected_answer' => true, 'follow_question_sequence' => true, 'tone' => 'Positive and appreciative, without exaggeration.'])
                ."\n".Prompts::REVIEW_STYLE
                ."\nWrite TWO different professional review drafts. option_1: professional and concise. option_2: professional and more detailed, different opening and wording, same sequence of points."
                ."\n<business_data>\n".json_encode($business)."\n</business_data>\n<customer_responses>\n".json_encode($customer)."\n</customer_responses>",
                'review_draft_options',
                ['type' => 'object', 'additionalProperties' => false, 'required' => ['option_1', 'option_2'], 'properties' => ['option_1' => ['type' => 'string'], 'option_2' => ['type' => 'string']]]);
        } catch (AiException $e) {
            return back()->with('ai_test', ['ok' => false, 'title' => 'Sample review failed', 'message' => $this->explain($e)]);
        }

        return back()->with('ai_test', ['ok' => true, 'title' => 'Sample reviews (Shree Motors · General Service · 5★ · Quick service, Friendly staff, Transparent pricing, ready on time)',
            'message' => '', 'reviews' => [ReviewGenerator::clean((string) ($out['option_1'] ?? '')), ReviewGenerator::clean((string) ($out['option_2'] ?? ''))]]);
    }

    /** Plain-language fix for each error code (Admin only). */
    private function explain(AiException $e): string
    {
        $fix = match (true) {
            $e->codeName === 'disabled' => 'AI is switched off. Tick “AI enabled” and save.',
            $e->codeName === 'not_configured' => 'No API key. Paste your OpenAI API key above and save.',
            $e->codeName === 'invalid_key' => 'The API key was rejected (401). Create a new key at platform.openai.com → API keys and paste it again.',
            $e->codeName === 'rate_limited' => 'OpenAI returned 429: no credit on the OpenAI account or too many requests. Add credit under Billing at platform.openai.com.',
            $e->codeName === 'http_404' => 'Not found (404): check the base URL (it must end with /v1) and the model name.',
            $e->codeName === 'http_400' => 'Bad request (400): usually the model name is wrong or the model does not support structured outputs. Try gpt-4.1-mini.',
            $e->codeName === 'timeout' => 'Timed out: the server could not reach OpenAI in time. Raise “timeout seconds”, or ask your host to allow outgoing HTTPS to api.openai.com.',
            $e->codeName === 'budget_exhausted' => 'This month’s AI budget is used up. Raise “monthly budget inr” or set it to 0 (no limit).',
            $e->codeName === 'incomplete_output' => 'The answer was cut off. Increase “max output tokens” (e.g. 2000).',
            default => 'Error code: '.$e->codeName.'.',
        };

        return trim($fix.' '.($e->detail ? '— OpenAI says: '.$e->detail : ''));
    }

    /* ---------------------------------------------------------------- AI settings (unchanged behaviour) */

    private function saveSettings(Request $request)
    {
        $keys = collect(self::KEYS)->except('ai.model'); // the model is saved in "AI connection"
        $rules = $keys->mapWithKeys(fn ($t, $k) => [str_replace('.', '__', $k) => match ($t) { 'int' => 'required|integer|min:0', 'decimal' => 'required|numeric|min:0', default => 'required|string|max:80' }])->all();
        $data = $request->validate($rules);
        foreach ($keys as $k => $t) {
            $v = $data[str_replace('.', '__', $k)];
            Setting::put($k, $t === 'int' ? (int) $v : ($t === 'decimal' ? (string) $v : $v));
        }
        if ($request->filled('rate_model')) {
            $r = $request->validate(['rate_model' => 'required|string|max:80', 'rate_in' => 'required|numeric|min:0', 'rate_out' => 'required|numeric|min:0', 'rate_fx' => 'required|numeric|min:1', 'rate_from' => 'required|date']);
            // Historical rates are kept; a new effective-dated row is added.
            AiModelRate::create(['model' => $r['rate_model'], 'input_per_million_usd' => $r['rate_in'], 'output_per_million_usd' => $r['rate_out'], 'usd_inr' => $r['rate_fx'], 'effective_from' => $r['rate_from']]);
        }

        return back()->with('status', 'AI settings saved.');
    }

    public function prompt(Request $request)
    {
        $data = $request->validate(['purpose' => 'required|in:question_generation,review_generation,review_reply', 'system_prompt' => 'required|string|max:8000']);
        DB::transaction(function () use ($data) {
            AiPromptVersion::where('purpose', $data['purpose'])->update(['is_active' => false]);
            AiPromptVersion::create($data + ['version' => (int) AiPromptVersion::where('purpose', $data['purpose'])->max('version') + 1, 'is_active' => true]);
        });

        return back()->with('status', 'New prompt version activated.');
    }
}
