@extends('layouts.admin')
@section('title', 'AI Management')
@section('content')
<h1 class="h1 mb-1">AI management</h1>
<p class="muted mb-4">Estimated spend this month: ₹{{ number_format($month, 2) }}. API keys live only in the server environment and are never shown here.</p>
<form method="POST" action="{{ route('admin.ai.settings') }}" class="card space-y-4">@csrf @method('PUT')
    <div class="grid gap-4 md:grid-cols-4">
        @foreach ($settings as $k => $v)
            <div><label class="label">{{ label(str_replace(['ai.', 'abuse.', 'questionnaire.'], '', $k)) }}</label><input name="{{ str_replace('.', '__', $k) }}" value="{{ $v }}" class="input"></div>
        @endforeach
    </div>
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
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    @foreach (['question_generation' => 'Question generation prompt', 'review_generation' => 'Review generation prompt'] as $purpose => $title)
        @php
            // No saved versions yet for this purpose → the grouped collection has no key; fall back to the default prompt.
            $active = ($prompts[$purpose] ?? collect())->firstWhere('is_active', true);
        @endphp
        <form method="POST" action="{{ route('admin.ai.prompts') }}" class="card space-y-2">@csrf
            <h2 class="h2">{{ $title }}</h2>
            <p class="help">Active: {{ $active ? 'v'.$active->version : 'default' }}. Saving creates a new version. Keep the no-fabrication, sentiment-preservation and prompt-injection rules.</p>
            <input type="hidden" name="purpose" value="{{ $purpose }}">
            <textarea name="system_prompt" rows="14" class="input font-mono text-xs">{{ $active?->system_prompt ?? $defaults[$purpose] }}</textarea>
            <button class="btn-secondary">Save new version</button>
        </form>
    @endforeach
</div>
@endsection