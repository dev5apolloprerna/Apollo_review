@extends('layouts.admin')
@section('title', 'Feedback & Reviews')
@section('content')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="h1">Feedback &amp; reviews{{ $account ? ' — '.$account->name : '' }}</h1>
        <p class="muted">Answers end customers gave on every business's QR page, with their AI review drafts.</p>
    </div>
    @if ($account)<a href="{{ route('admin.customers.show', $account) }}" class="btn-secondary">← Back to {{ $account->name }}</a>@endif
</div>
<div class="mb-4 flex flex-wrap gap-2 text-sm">
    @foreach (\App\Support\RatingFlow::BUCKETS as $k => $v)
        <a href="{{ route('admin.feedback.index', array_filter(['rating' => $k, 'account' => $account?->id])) }}" class="{{ ['poor' => 'badge-red', 'average' => 'badge-amber', 'good' => 'badge-green'][$k] }}">{{ \App\Support\RatingFlow::describe($k) }}: {{ $counts[$k] ?? 0 }}</a>
    @endforeach
</div>
<form class="mb-4 flex flex-wrap gap-2">
    @if ($account)<input type="hidden" name="account" value="{{ $account->id }}">@endif
    <input name="q" value="{{ request('q') }}" placeholder="Business, campaign or comment" class="input w-60">
    <select name="rating" class="input w-auto"><option value="">Any rating</option>@foreach (\App\Support\RatingFlow::BUCKETS as $k => $v)<option value="{{ $k }}" @selected(request('rating') === $k)>{{ \App\Support\RatingFlow::describe($k) }}</option>@endforeach</select>
    <select name="sentiment" class="input w-auto"><option value="">Any sentiment</option>@foreach (['positive', 'neutral', 'negative', 'mixed'] as $s)<option value="{{ $s }}" @selected(request('sentiment') === $s)>{{ label($s) }}</option>@endforeach</select>
    <select name="ai" class="input w-auto"><option value="">AI draft: any</option><option value="yes" @selected(request('ai') === 'yes')>With AI draft</option><option value="no" @selected(request('ai') === 'no')>Without AI draft</option></select>
    <input type="date" name="from" value="{{ request('from') }}" class="input w-auto" aria-label="From date">
    <input type="date" name="to" value="{{ request('to') }}" class="input w-auto" aria-label="To date">
    <button class="btn-secondary">Filter</button>
</form>
@include('shared.table', ['rows' => $sessions, 'columns' => [
    'Date' => fn ($s) => $s->completed_at->format('d M Y, h:i A'),
    // Name typed by the customer, or the WhatsApp client the review link was sent to.
    'Customer' => fn ($s) => new \Illuminate\Support\HtmlString(view('shared.feedback-customer', ['session' => $s])->render()),
    'Business' => fn ($s) => \App\View\Cells::business($s->campaign->profile, $s->campaign->businessAccount?->name, 26, $s->campaign->businessAccount?->name),
    'Campaign' => fn ($s) => \Illuminate\Support\Str::limit($s->campaign->name, 30, '...'),
    'Rating' => fn ($s) => new \Illuminate\Support\HtmlString(view('shared.rating', ['session' => $s])->render()),
    'Review / comment' => fn ($s) => \App\View\Cells::text($s->review_text ?: $s->additional_comments, 90),
    'Went to Google' => fn ($s) => $s->google_redirected_at ? 'Yes' : 'No',
    'AI drafts' => fn ($s) => $s->drafts_count,
    '' => fn ($s) => new \Illuminate\Support\HtmlString('<a href="'.e(route('admin.feedback.show', $s)).'" class="whitespace-nowrap font-semibold text-brand-700 hover:underline" x-data @click.prevent="$dispatch(\'open-review\', { url: $el.href })">View full review</a>'),
], 'empty' => 'No feedback yet.'])
@include('shared.review-modal')
@endsection
