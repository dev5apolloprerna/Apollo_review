@extends('layouts.admin')
@section('title', 'AI Management')
@section('content')
@php $c = $connection; @endphp
<h1 class="h1 mb-1">AI management</h1>
<p class="muted mb-4">Estimated spend this month: ₹{{ number_format($month, 2) }}.</p>

{{-- ======================= AI connection ======================= --}}
<div class="card mb-6 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="h2">1. AI connection (OpenAI)</h2>
            <p class="muted text-sm">Used for the 2 AI review options on the QR page and for “Generate questions with AI”.</p>
        </div>
        <div class="text-right text-sm">
            @if (! $c['enabled'])
                <span class="badge-gray">AI switched off</span>
            @elseif (! $c['source'])
                <span class="badge-red">Not configured — no API key</span>
            @else
                <span class="badge-green">Configured · key {{ $c['masked'] }} ({{ $c['source'] === 'admin' ? 'saved here, encrypted' : 'from .env' }})</span>
            @endif
            <div class="mt-1 text-xs text-slate-500">
                @if ($c['last_success'])Last success: {{ $c['last_success']->created_at->diffForHumans() }} ({{ $c['last_success']->model }})@endif
                @if ($c['last_failure'] && (! $c['last_success'] || $c['last_failure']->created_at > $c['last_success']->created_at))
                    <br><span class="text-rose-600">Last error: {{ $c['last_failure']->error_code }} · {{ $c['last_failure']->created_at->diffForHumans() }}</span>
                @endif
            </div>
        </div>
    </div>

    @if ($t = session('ai_test'))
        <div class="rounded-lg p-3 text-sm ring-1 {{ $t['ok'] ? 'bg-emerald-50 text-emerald-900 ring-emerald-200' : 'bg-rose-50 text-rose-900 ring-rose-200' }}">
            <div class="font-semibold">{{ $t['ok'] ? '✅' : '❌' }} {{ $t['title'] }}</div>
            @if ($t['message'])<div class="mt-1">{{ $t['message'] }}</div>@endif
            @foreach ($t['reviews'] ?? [] as $i => $r)
                <div class="mt-2 rounded bg-white p-3 text-slate-700 ring-1 ring-emerald-100"><span class="text-xs font-semibold uppercase text-slate-400">Option {{ $i + 1 }} · {{ $i === 0 ? 'Professional & concise' : 'Professional & detailed' }}</span><br>{{ $r }}</div>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.ai.settings') }}" class="grid gap-4 md:grid-cols-2">@csrf @method('PUT')
        <input type="hidden" name="section" value="connection">
        <div class="md:col-span-2">
            <label class="label">OpenAI API key</label>
            <input name="api_key" type="password" autocomplete="off" class="input font-mono" placeholder="{{ $c['masked'] ? 'Saved ('.$c['masked'].') — leave blank to keep it' : 'sk-...' }}">
            <p class="help">Get it at platform.openai.com → API keys → “Create new secret key”, and add credit under Billing. Saved encrypted; it is never shown again.</p>
        </div>
        <div>
            <label class="label">Model</label>
            <input name="model" list="ai-models" required class="input font-mono" value="{{ old('model', $c['model']) }}">
            <datalist id="ai-models">@foreach ($models as $m)<option value="{{ $m }}">@endforeach</datalist>
            <p class="help">Any OpenAI model that supports structured outputs. gpt-4.1-mini is fast and low-cost. For gpt-5.x models set “max output tokens” to about 2000.</p>
        </div>
        <div>
            <label class="label">Base URL (optional)</label>
            <input name="base_url" class="input font-mono" value="{{ old('base_url', $c['base_url']) }}" placeholder="https://api.openai.com/v1">
            <p class="help">Leave blank for OpenAI. Currently used: {{ $c['effective_base_url'] }}</p>
        </div>
        <label class="flex items-center gap-2 text-sm md:col-span-2"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" class="rounded" @checked($c['enabled'])> AI enabled (when off, customers get 2 suggestions built from their answers + write their own)</label>
        <div class="flex flex-wrap gap-2 md:col-span-2"><button class="btn-primary">Save connection</button></div>
    </form>

    <div class="flex flex-wrap gap-2 border-t pt-4">
        <form method="POST" action="{{ route('admin.ai.settings') }}">@csrf @method('PUT')<input type="hidden" name="section" value="test"><button class="btn-secondary">🔌 Test connection</button></form>
        <form method="POST" action="{{ route('admin.ai.settings') }}">@csrf @method('PUT')<input type="hidden" name="section" value="sample"><button class="btn-secondary">✨ Generate sample review</button></form>
        @if ($c['source'] === 'admin')
            <form method="POST" action="{{ route('admin.ai.settings') }}" data-confirm="Remove the saved API key? AI stops working unless a key is set in .env.">@csrf @method('PUT')<input type="hidden" name="section" value="remove_key"><button class="text-sm text-rose-600 underline">Remove saved key</button></form>
        @endif
    </div>
    <p class="help">Each test makes one small AI call (a fraction of a rupee). The sample uses your current review prompt, review length and model.</p>
</div>

{{-- ======================= AI settings ======================= --}}
<form method="POST" action="{{ route('admin.ai.settings') }}" class="card space-y-4">@csrf @method('PUT')
    <h2 class="h2">2. Limits & behaviour</h2>
    <div class="grid gap-4 md:grid-cols-4">
        @foreach ($settings as $k => $v)
            <div><label class="label">{{ label(str_replace(['ai.', 'abuse.', 'questionnaire.'], '', $k)) }}</label><input name="{{ str_replace('.', '__', $k) }}" value="{{ $v }}" class="input"></div>
        @endforeach
    </div>
    <p class="help">review_length: short / medium / long · max_output_tokens: 800 for gpt-4.x, ~2000 for gpt-5.x · monthly_budget_inr: 0 = no limit · regenerations_per_session: how many times a customer can tap Regenerate.</p>
    <h2 class="h2 pt-2">Add model pricing rate (keeps history)</h2>
    <div class="grid gap-3 md:grid-cols-5"><input name="rate_model" placeholder="Model" class="input"><input name="rate_in" placeholder="USD / 1M input" class="input"><input name="rate_out" placeholder="USD / 1M output" class="input"><input name="rate_fx" placeholder="USD→INR" class="input"><input type="date" name="rate_from" class="input"></div>
    <button class="btn-primary">Save AI settings</button>
</form>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="card"><h2 class="h2">Model rate history</h2>
        <table class="table mt-2"><thead><tr><th>Model</th><th>In</th><th>Out</th><th>FX</th><th>From</th></tr></thead><tbody>@foreach ($rates as $r)<tr><td>{{ $r->model }}</td><td>{{ $r->input_per_million_usd }}</td><td>{{ $r->output_per_million_usd }}</td><td>{{ $r->usd_inr }}</td><td>{{ $r->effective_from?->format('d M Y') }}</td></tr>@endforeach</tbody></table></div>
    <div class="card"><h2 class="h2">Usage (30 days)</h2>
        <table class="table mt-2"><thead><tr><th>Date</th><th>Type</th><th>OK</th><th>Failed</th><th>Tokens</th><th>₹</th><th>ms</th></tr></thead><tbody>@foreach ($usage as $u)<tr><td>{{ $u->d }}</td><td>{{ $u->request_type }}</td><td>{{ $u->ok }}</td><td>{{ $u->failed }}</td><td>{{ number_format($u->i + $u->o) }}</td><td>{{ number_format($u->cost, 2) }}</td><td>{{ (int) $u->ms }}</td></tr>@endforeach</tbody></table></div>
</div>

{{-- ======================= Prompts ======================= --}}
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    @foreach (['question_generation' => '3. Question generation prompt', 'review_generation' => '3. Review generation prompt', 'review_reply' => '3. Google review reply prompt'] as $purpose => $title)
        @php
            // No saved versions yet for this purpose → the grouped collection has no key; fall back to the default prompt.
            $active = ($prompts[$purpose] ?? collect())->firstWhere('is_active', true);
        @endphp
        <form method="POST" action="{{ route('admin.ai.prompts') }}" class="card space-y-2">@csrf
            <h2 class="h2">{{ $title }}</h2>
            <p class="help">Active: {{ $active ? 'v'.$active->version : 'built-in default (recommended)' }}. Saving creates a new version. Keep the no-fabrication, sentiment-preservation and prompt-injection rules.
                @if ($active && $purpose === 'review_generation') To go back to the built-in professional prompt, paste it from app/Services/Ai/Prompts.php and save.@endif</p>
            <input type="hidden" name="purpose" value="{{ $purpose }}">
            <textarea name="system_prompt" rows="14" class="input font-mono text-xs">{{ $active?->system_prompt ?? $defaults[$purpose] }}</textarea>
            <button class="btn-secondary">Save new version</button>
        </form>
    @endforeach
</div>
@endsection
