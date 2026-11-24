@extends(auth('web')->user()->businessAccount->onboarded_at ? 'layouts.app' : 'layouts.base')
@section('title', 'Questions — '.$campaign->name)
@section(auth('web')->user()->businessAccount->onboarded_at ? 'content' : 'body')
<div class="{{ auth('web')->user()->businessAccount->onboarded_at ? '' : 'mx-auto max-w-5xl p-6' }}">
@unless (auth('web')->user()->businessAccount->onboarded_at)
    @include('layouts.partials.flash')
    <a href="{{ route('onboarding.show', 4) }}" class="text-sm text-brand-700">← Back to setup</a>
@endunless
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="h1">Questionnaire — {{ $campaign->name }}</h1><p class="muted">Editing draft v{{ $draft->version }}. Published versions are kept so past feedback stays accurate. Recommended: {{ $recommended[0] }}–{{ $recommended[1] }} questions.</p></div>
    <div class="flex gap-2">
        <a href="{{ route('questionnaire.preview', $campaign) }}" target="_blank" class="btn-secondary">Preview</a>
        <form method="POST" action="{{ route('questionnaire.publish', $campaign) }}">@csrf<button class="btn-primary">Publish</button></form>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <ul class="space-y-3" data-sortable="{{ route('questions.reorder', $campaign) }}">
            @forelse ($draft->questions as $q)
                <li data-id="{{ $q->id }}" class="card p-4" x-data="{ edit: false }">
                    <div class="flex items-start gap-3" x-show="!edit">
                        <span data-handle class="cursor-move pt-1 text-slate-400" title="Drag to reorder">⋮⋮</span>
                        <div class="flex-1">
                            <div class="font-medium {{ $q->is_active ? '' : 'text-slate-400 line-through' }}">{{ $q->title }}</div>
                            <div class="mt-1 text-xs text-slate-500">{{ label($q->type) }} · {{ $q->is_required ? 'Required' : 'Optional' }} · {{ strtoupper($q->source) }}@if ($q->options) · {{ implode(' / ', $q->options) }}@endif @if ($q->allow_other) · +Other @endif</div>
                        </div>
                        <button @click="edit = true" class="text-sm text-brand-700">Edit</button>
                        <form method="POST" action="{{ route('questions.destroy', [$campaign, $q]) }}" data-confirm="Delete this question?">@csrf @method('DELETE')<button class="text-sm text-rose-600">Delete</button></form>
                    </div>
                    <div x-show="edit" x-cloak>@include('customer.partials.question-form', ['q' => $q, 'action' => route('questions.update', [$campaign, $q]), 'method' => 'PUT'])</div>
                </li>
            @empty
                <li class="card text-center text-slate-500">No questions yet — generate with AI, use a template, or add one manually.</li>
            @endforelse
        </ul>
        <div class="card">
            <h2 class="h2">Add a question</h2>
            @include('customer.partials.question-form', ['q' => new \App\Models\Question(['type' => 'single_select', 'is_active' => true, 'scale' => 5]), 'action' => route('questions.store', $campaign), 'method' => 'POST'])
        </div>
    </div>
    <div class="space-y-4">
        <div class="card">
            <h2 class="h2">✨ Generate with AI</h2>
            <p class="muted mt-1">Replaces the draft questions with AI-suggested, balanced questions for your industry and services. Used {{ $aiUsed }} / {{ $aiLimit }} this month.</p>
            <form method="POST" action="{{ route('questionnaire.generate', $campaign) }}" class="mt-4 space-y-2">@csrf
                <select name="count" class="input">@foreach (range(3, 8) as $n)<option value="{{ $n }}" @selected($n === $recommended[1])>{{ $n }} questions</option>@endforeach</select>
                <select name="language" class="input">@foreach (config('apollo.supported_languages') as $c => $n)<option value="{{ $c }}" @selected($campaign->profile->preferred_language === $c)>{{ $n }}</option>@endforeach</select>
                <button class="btn-primary w-full" @disabled($aiUsed >= $aiLimit)>Generate Questions with AI</button>
            </form>
        </div>
        @if ($templates->isNotEmpty())
        <div class="card">
            <h2 class="h2">Templates</h2>
            <form method="POST" action="{{ route('questionnaire.template', $campaign) }}" class="mt-3 space-y-2" data-confirm="Replace the draft questions with this template?">@csrf
                <select name="template_id" class="input">@foreach ($templates as $t)<option value="{{ $t->id }}">{{ $t->name }} (v{{ $t->version }})</option>@endforeach</select>
                <button class="btn-secondary w-full">Apply template</button>
            </form>
        </div>
        @endif
    </div>
</div>
</div>
@endsection
