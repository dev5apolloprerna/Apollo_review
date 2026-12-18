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

@include('customer.partials.template-status', ['draft' => $draft, 'suggested' => $suggested, 'templates' => $templates, 'aiReady' => $aiReady])

@php
    $driver = \App\Support\RatingFlow::driver($draft->questions);
    $driverMax = $driver ? \App\Support\RatingFlow::max($driver) : 5;
    $followUps = $draft->questions->filter(fn ($q) => ! empty($q->show_for) && $q->id !== $driver?->id);
    $misplaced = $driver ? $followUps->filter(fn ($q) => $q->sort_order < $driver->sort_order) : collect();
@endphp
@if ($followUps->isNotEmpty() && ! $driver)
    <div class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200">⚠ You have rating-based questions but no active star / emoji rating question. Those questions will not be asked until you add an overall rating question at the top.</div>
@endif
@php
    // Flow check: Rating → Service → Questions for EVERY rating → Review.
    $cov = \App\Services\Questionnaire\QuestionnaireService::coverage($draft->questions);
    $liveCov = $campaign->activeVersion ? \App\Services\Questionnaire\QuestionnaireService::coverage($campaign->activeVersion->questions) : null;
    $bucketNames = ['good' => 'Good '.\App\Support\RatingFlow::rangeLabel('good', $driverMax), 'average' => 'Average '.\App\Support\RatingFlow::rangeLabel('average', $driverMax), 'poor' => 'Poor '.\App\Support\RatingFlow::rangeLabel('poor', $driverMax)];
@endphp
@error('questions')<div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800 ring-1 ring-rose-200">{{ $message }}</div>@enderror
@if ($liveCov && (! $liveCov['has_rating'] || $liveCov['missing']))
    <div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800 ring-1 ring-rose-200">
        ⚠ Your <strong>live QR</strong> is incomplete:
        @if (! $liveCov['has_rating'])
            <span>no overall star rating question.</span>
        @endif
        @if ($liveCov['missing'])
            <span>no questions for {{ collect($liveCov['missing'])->map(fn ($b) => $bucketNames[$b])->implode(', ') }} — these customers skip straight from the service to the review.</span>
        @endif
        Fix it below and click <strong>Publish</strong>.
    </div>
@endif
<div class="card mb-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="h2">Customer flow check</h2>
            <p class="muted text-sm">1 ⭐ Rating → 2 Service → 3 Questions for that rating → 4 Review (2 AI options + write own)</p>
        </div>
        @if (! $cov['has_rating'] || $cov['missing'])
            <form method="POST" action="{{ route('questionnaire.rating-flow', $campaign) }}">@csrf<button class="btn-primary">Fix: add missing questions</button></form>
        @endif
    </div>
    <div class="mt-3 grid gap-2 text-sm sm:grid-cols-4">
        <div class="rounded-lg p-2 ring-1 {{ $cov['has_rating'] ? 'bg-emerald-50 ring-emerald-200' : 'bg-rose-50 ring-rose-200' }}">{{ $cov['has_rating'] ? '✅' : '❌' }} Star rating question</div>
        @foreach (['good', 'average', 'poor'] as $b)
            <div class="rounded-lg p-2 ring-1 {{ $cov[$b] ? 'bg-emerald-50 ring-emerald-200' : 'bg-rose-50 ring-rose-200' }}">{{ $cov[$b] ? '✅' : '❌' }} {{ $bucketNames[$b] }}: {{ $cov[$b] }} question(s)</div>
        @endforeach
    </div>
    <p class="help mt-2">Customers see the questions in the order shown below (drag ⋮⋮ to change it). The AI review mentions the answers in the same order. Changes go live only after <strong>Publish</strong>.</p>
</div>
@if ($misplaced->isNotEmpty())
    <div class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800 ring-1 ring-amber-200">⚠ Drag these below the overall rating question, otherwise they are skipped: {{ $misplaced->pluck('title')->implode(', ') }}</div>
@endif

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-3 lg:col-span-2">
        <ul class="space-y-3" data-sortable="{{ route('questions.reorder', $campaign) }}">
            @forelse ($draft->questions as $q)
                <li data-id="{{ $q->id }}" class="card p-4" x-data="{ edit: false }">
                    <div class="flex items-start gap-3" x-show="!edit">
                        <span data-handle class="cursor-move pt-1 text-slate-400" title="Drag to reorder">⋮⋮</span>
                        <div class="flex-1">
                            <div class="font-medium {{ $q->is_active ? '' : 'text-slate-400 line-through' }}">{{ $q->title }}</div>
                            <div class="mt-1 flex flex-wrap gap-1">
                                @if ($driver && $q->id === $driver->id)<span class="badge-green">⭐ Overall rating — decides the follow-up questions</span>
                                @elseif ($q->show_for)
                                    @foreach ($q->show_for as $b)<span class="{{ ['poor' => 'badge-red', 'average' => 'badge-amber', 'good' => 'badge-green'][$b] ?? 'badge-gray' }}">Only if {{ \App\Support\RatingFlow::describe($b, $driverMax) }}</span>@endforeach
                                @else<span class="badge-gray">Asked to everyone</span>@endif
                            </div>
                            <div class="mt-1 text-xs text-slate-500">{{ label($q->type) }} · {{ $q->is_required ? 'Required' : 'Optional' }} · {{ strtoupper($q->source) }}@if ($q->options) · {{ implode(' / ', $q->options) }}@endif @if ($q->allow_other) · +Other @endif</div>
                        </div>
                        <button @click="edit = true" class="text-sm text-brand-700">Edit</button>
                        <form method="POST" action="{{ route('questions.destroy', [$campaign, $q]) }}" data-confirm="Delete this question?">@csrf @method('DELETE')<button class="text-sm text-rose-600">Delete</button></form>
                    </div>
                    <div x-show="edit" x-cloak>@include('customer.partials.question-form', ['q' => $q, 'action' => route('questions.update', [$campaign, $q]), 'method' => 'PUT'])</div>
                </li>
            @empty
                <li class="card text-center text-slate-500">No questions yet — {{ $templates->isNotEmpty() ? 'use a template, ' : '' }}{{ $aiReady ? 'generate with AI, ' : '' }}or add one manually.</li>
            @endforelse
        </ul>
        <div class="card">
            <h2 class="h2">Add a question</h2>
            @include('customer.partials.question-form', ['q' => new \App\Models\Question(['type' => 'single_select', 'is_active' => true, 'scale' => 5]), 'action' => route('questions.store', $campaign), 'method' => 'POST'])
        </div>
    </div>
    <div class="space-y-4">
        @if ($templates->isNotEmpty())
        <div class="card">
            <h2 class="h2">Templates</h2>
            <p class="muted mt-1">Ready-made questions for your industry, category and services.@if ($suggested) The recommended one is pre-selected.@endif</p>
            <form method="POST" action="{{ route('questionnaire.template', $campaign) }}" class="mt-3 space-y-2" data-confirm="Replace the draft questions with this template?">@csrf
                <select name="template_id" class="input">
                    @foreach ($templates as $t)
                        <option value="{{ $t->id }}" @selected((int) $t->id === (int) ($draft->question_template_id ?? $suggested?->id))>{{ $t->name }} (v{{ $t->version }}){{ $suggested && $suggested->id === $t->id ? ' — recommended' : '' }}</option>
                    @endforeach
                </select>
                <button class="btn-secondary w-full">Apply template</button>
            </form>
        </div>
        @endif
        <div class="card ring-2 ring-brand-100">
            <h2 class="h2">⭐ Rating-based questions</h2>
            <p class="muted mt-1">Ask different follow-up questions depending on the customer's overall rating:</p>
            <ul class="mt-2 space-y-1 text-sm">
                <li><span class="badge-red">Poor {{ \App\Support\RatingFlow::rangeLabel('poor', $driverMax) }}</span> → “What went wrong?”</li>
                <li><span class="badge-amber">Average {{ \App\Support\RatingFlow::rangeLabel('average', $driverMax) }}</span> → “What would make it 5 stars?”</li>
                <li><span class="badge-green">Good {{ \App\Support\RatingFlow::rangeLabel('good', $driverMax) }}</span> → “What did you like most?”</li>
            </ul>
            <form method="POST" action="{{ route('questionnaire.rating-flow', $campaign) }}" class="mt-4">@csrf
                <button class="btn-primary w-full">Add recommended follow-up questions</button>
            </form>
            <p class="help mt-2">Or open any question → “Ask this question when the overall rating is” and tick Poor / Average / Good. Every customer can still go to Google whatever rating they give.</p>
        </div>
        <div class="card">
            <h2 class="h2">✨ Generate with AI</h2>
            <p class="muted mt-1">Replaces the draft questions with AI-suggested, balanced questions for your industry and services{{ $draft->template ? ', based on the “'.$draft->template->name.'” template' : '' }}. Used {{ $aiUsed }} / {{ $aiLimit }} this month.</p>
            @if ($aiReady)
                <form method="POST" action="{{ route('questionnaire.generate', $campaign) }}" class="mt-4 space-y-2" data-confirm="Replace the draft questions with AI-generated ones?">@csrf
                    <select name="count" class="input" aria-label="Questions per rating">@foreach (range(\App\Services\Ai\QuestionGenerator::MIN_PER_RATING, \App\Services\Ai\QuestionGenerator::MAX_PER_RATING) as $n)<option value="{{ $n }}" @selected($n === \App\Services\Ai\QuestionGenerator::perRating())>{{ $n }} questions per rating (Good, Average, Poor)</option>@endforeach</select>
                    <select name="language" class="input">@foreach (config('apollo.supported_languages') as $c => $n)<option value="{{ $c }}" @selected($campaign->profile->preferred_language === $c)>{{ $n }}</option>@endforeach</select>
                    <button class="btn-primary w-full" @disabled($aiUsed >= $aiLimit)>Generate Questions with AI</button>
                </form>
            @else
                <p class="mt-3 text-sm text-slate-500">AI has not been switched on yet. Please contact {{ \App\Support\Brand::NAME }} support. Until then, use a template or add questions manually.</p>
            @endif
        </div>
    </div>
</div>
</div>
@endsection
