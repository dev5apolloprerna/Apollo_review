<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModelRate;
use App\Models\AiPromptVersion;
use App\Models\AiUsageLog;
use App\Models\Setting;
use App\Services\Ai\Prompts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AiController extends Controller
{
    public const KEYS = [
        'ai.model' => 'string', 'ai.timeout_seconds' => 'int', 'ai.retry_limit' => 'int', 'ai.max_output_tokens' => 'int',
        'ai.max_comment_chars' => 'int', 'ai.review_length' => 'string', 'ai.regenerations_per_session' => 'int',
        'ai.question_generations_per_month' => 'int', 'ai.monthly_budget_inr' => 'decimal', 'ai.daily_alert_inr' => 'decimal', 'ai.monthly_alert_inr' => 'decimal',
        'abuse.max_sessions_per_ip_per_hour' => 'int', 'questionnaire.min_questions' => 'int', 'questionnaire.max_questions' => 'int',
        'questionnaire.default_questions' => 'int', 'questionnaire.max_text_chars' => 'int',
    ];

    public function index()
    {
        return view('admin.ai', [
            'settings' => collect(self::KEYS)->mapWithKeys(fn ($t, $k) => [$k => Setting::get($k)]),
            'rates' => AiModelRate::latest('effective_from')->get(),
            'prompts' => AiPromptVersion::orderBy('purpose')->orderByDesc('version')->get()->groupBy('purpose'),
            'defaults' => ['question_generation' => Prompts::QUESTION_GENERATION, 'review_generation' => Prompts::REVIEW_GENERATION],
            'usage' => AiUsageLog::where('created_at', '>=', now()->subDays(30))->selectRaw("DATE(created_at) d, request_type, SUM(status='success') ok, SUM(status='failed') failed, SUM(input_tokens) i, SUM(output_tokens) o, SUM(estimated_cost_inr) cost, AVG(duration_ms) ms")
                ->groupBy('d', 'request_type')->orderByDesc('d')->get(),
            'month' => (float) AiUsageLog::where('created_at', '>=', now()->startOfMonth())->sum('estimated_cost_inr'),
        ]);
    }

    public function settings(Request $request)
    {
        $rules = collect(self::KEYS)->mapWithKeys(fn ($t, $k) => [str_replace('.', '__', $k) => match ($t) { 'int' => 'required|integer|min:0', 'decimal' => 'required|numeric|min:0', default => 'required|string|max:80' }])->all();
        $data = $request->validate($rules);
        foreach (self::KEYS as $k => $t) {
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
        $data = $request->validate(['purpose' => 'required|in:question_generation,review_generation', 'system_prompt' => 'required|string|max:8000']);
        DB::transaction(function () use ($data) {
            AiPromptVersion::where('purpose', $data['purpose'])->update(['is_active' => false]);
            AiPromptVersion::create($data + ['version' => (int) AiPromptVersion::where('purpose', $data['purpose'])->max('version') + 1, 'is_active' => true]);
        });

        return back()->with('status', 'New prompt version activated.');
    }
}
