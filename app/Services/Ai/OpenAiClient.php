<?php

namespace App\Services\Ai;

use App\Models\AiModelRate;
use App\Models\AiUsageLog;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Centralised OpenAI Responses API client with JSON-schema structured outputs.
 *
 * Configuration (Admin → AI Management → "AI connection"):
 *   - API key: saved ENCRYPTED in the settings table (ai.openai_api_key); falls back to OPENAI_API_KEY in .env
 *   - Base URL: ai.base_url → services.openai.base_url → https://api.openai.com/v1
 *   - Model: ai.model (default gpt-4.1-mini)
 *   - On/off: ai.enabled
 * The API key stays on the server; prompts and customer text are never written to logs.
 */
class OpenAiClient
{
    public const DEFAULT_BASE_URL = 'https://api.openai.com/v1';

    public function apiKey(): ?string
    {
        $key = Setting::get('ai.openai_api_key') ?: config('services.openai.key');

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    /** Where the key comes from: 'admin', 'env' or null (not configured). */
    public function keySource(): ?string
    {
        if (is_string($k = Setting::get('ai.openai_api_key')) && trim($k) !== '') {
            return 'admin';
        }

        return config('services.openai.key') ? 'env' : null;
    }

    public function baseUrl(): string
    {
        $url = Setting::get('ai.base_url') ?: config('services.openai.base_url') ?: self::DEFAULT_BASE_URL;

        return rtrim((string) $url, '/');
    }

    public function enabled(): bool
    {
        return Setting::bool('ai.enabled', true);
    }

    /** AI can be used: switched on and an API key is present. */
    public function isConfigured(): bool
    {
        return $this->enabled() && $this->apiKey() !== null;
    }

    /**
     * @param  array<string,mixed>  $schema  JSON schema for the structured output
     * @param  array<string,mixed>  $context  ids for usage logging; min_output_tokens / min_timeout raise the Admin limits for long answers
     * @return array<string,mixed>
     *
     * @throws AiException
     */
    public function structured(string $requestType, string $systemPrompt, string $userContent, string $schemaName, array $schema, array $context = []): array
    {
        if (! $this->enabled()) {
            throw new AiException('disabled', 'AI is switched off in Admin → AI Management.');
        }
        $key = $this->apiKey();
        if (! $key) {
            throw new AiException('not_configured', 'AI service is not configured. Add the OpenAI API key in Admin → AI Management.');
        }
        $model = Setting::get('ai.model', 'gpt-4.1-mini');
        $timeout = max(Setting::int('ai.timeout_seconds', 25), (int) ($context['min_timeout'] ?? 0));
        $retries = Setting::int('ai.retry_limit', 1);
        $maxOut = max(Setting::int('ai.max_output_tokens', 800), (int) ($context['min_output_tokens'] ?? 0));
        $started = microtime(true);
        $log = ['request_type' => $requestType, 'model' => $model] + array_intersect_key($context, array_flip(['business_account_id', 'business_profile_id', 'review_campaign_id', 'is_regeneration']));

        $this->assertBudget();

        try {
            $response = Http::withToken($key)
                ->baseUrl($this->baseUrl())
                ->acceptJson()
                ->timeout($timeout)
                ->retry($retries + 1, 400, fn ($e) => $e instanceof ConnectionException || ($e->response?->status() ?? 0) >= 500 || ($e->response?->status() ?? 0) === 429, throw: false)
                ->post('/responses', [
                    'model' => $model,
                    'max_output_tokens' => $maxOut,
                    'input' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userContent],
                    ],
                    'text' => ['format' => ['type' => 'json_schema', 'name' => $schemaName, 'strict' => true, 'schema' => $schema]],
                ]);
        } catch (ConnectionException) {
            $this->logUsage($log + ['status' => 'failed', 'error_code' => 'timeout'], 0, 0, $started);
            throw new AiException('timeout', 'The AI service timed out. Please try again.');
        }

        if (! $response->successful()) {
            $code = match (true) {
                $response->status() === 401 => 'invalid_key',
                $response->status() === 429 => 'rate_limited',
                default => 'http_'.$response->status(),
            };
            $this->logUsage($log + ['status' => 'failed', 'error_code' => $code], 0, 0, $started);
            // Keep the provider's own message for the admin "Test connection" screen (never shown to end customers).
            throw new AiException($code, 'The AI service is temporarily unavailable.', (string) ($response->json('error.message') ?? ''));
        }

        $json = $response->json();
        $in = (int) data_get($json, 'usage.input_tokens', 0);
        $out = (int) data_get($json, 'usage.output_tokens', 0);
        if (data_get($json, 'status') === 'incomplete') {
            // Usually max_output_tokens too low (reasoning models spend tokens "thinking" before writing).
            $this->logUsage($log + ['status' => 'failed', 'error_code' => 'incomplete_output'], $in, $out, $started);
            throw new AiException('incomplete_output', 'The AI response was cut off.', 'Reason: '.data_get($json, 'incomplete_details.reason', 'unknown').'. Increase "max output tokens" in AI Management (e.g. 2000 for gpt-5.x models).');
        }
        $text = $json['output_text'] ?? collect(data_get($json, 'output', []))
            ->flatMap(fn ($o) => $o['content'] ?? [])->firstWhere('type', 'output_text')['text'] ?? null;
        $refusal = collect(data_get($json, 'output', []))->flatMap(fn ($o) => $o['content'] ?? [])->firstWhere('type', 'refusal');

        $data = $text ? json_decode($text, true) : null;
        if ($refusal || ! is_array($data)) {
            $this->logUsage($log + ['status' => 'failed', 'error_code' => $refusal ? 'refusal' : 'invalid_output'], $in, $out, $started);
            throw new AiException('invalid_output', 'The AI returned an unusable response.');
        }

        $this->logUsage($log + ['status' => 'success'], $in, $out, $started);

        return $data;
    }

    private function logUsage(array $row, int $in, int $out, float $started): void
    {
        AiUsageLog::create($row + [
            'input_tokens' => $in,
            'output_tokens' => $out,
            'estimated_cost_inr' => $this->cost($row['model'], $in, $out),
            'duration_ms' => (int) ((microtime(true) - $started) * 1000),
        ]);
    }

    public function cost(string $model, int $in, int $out): float
    {
        $rate = AiModelRate::where('model', $model)->where('effective_from', '<=', now()->toDateString())->latest('effective_from')->first();
        if (! $rate) {
            return 0.0;
        }

        return round((($in * $rate->input_per_million_usd) + ($out * $rate->output_per_million_usd)) / 1_000_000 * $rate->usd_inr, 6);
    }

    /** Hard stop when the configured monthly AI budget is exhausted. */
    private function assertBudget(): void
    {
        $budget = (float) Setting::get('ai.monthly_budget_inr', 0);
        if ($budget <= 0) {
            return;
        }
        $spent = (float) AiUsageLog::where('created_at', '>=', now()->startOfMonth())->sum('estimated_cost_inr');
        if ($spent >= $budget) {
            throw new AiException('budget_exhausted', 'AI generation is temporarily unavailable.');
        }
    }
}
