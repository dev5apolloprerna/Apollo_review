@extends('layouts.app')
@section('title', 'Feedback & Reviews')
@section('content')
<h1 class="h1">Feedback &amp; reviews</h1>
<p class="muted mb-4">Every answer your customers gave after scanning your QR, with the AI review drafts they created. This is private feedback — Google reviews themselves stay on Google.</p>

<div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
    <a href="{{ route('feedback.index') }}" class="card p-4 hover:ring-2"><div class="text-xs text-slate-500">All feedback</div><div class="text-2xl font-bold">{{ $total }}</div></a>
    <div class="card p-4"><div class="text-xs text-slate-500">Average rating</div><div class="text-2xl font-bold">{{ $average ? number_format($average, 1).' ★' : '—' }}</div></div>
    @foreach (['good' => 'text-emerald-700', 'average' => 'text-amber-700', 'poor' => 'text-rose-700'] as $b => $cls)
        <a href="{{ route('feedback.index', ['rating' => $b]) }}" class="card p-4 hover:ring-2 {{ request('rating') === $b ? 'ring-2' : '' }}"><div class="text-xs text-slate-500">{{ \App\Support\RatingFlow::describe($b) }}</div><div class="text-2xl font-bold {{ $cls }}">{{ $counts[$b] ?? 0 }}</div></a>
    @endforeach
</div>

<form class="mb-4 flex flex-wrap gap-2">
    <select name="campaign" class="input w-auto"><option value="">All campaigns</option>@foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected(request('campaign') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="rating" class="input w-auto"><option value="">Any rating</option>@foreach (\App\Support\RatingFlow::BUCKETS as $k => $v)<option value="{{ $k }}" @selected(request('rating') === $k)>{{ \App\Support\RatingFlow::describe($k) }}</option>@endforeach</select>
    <select name="sentiment" class="input w-auto"><option value="">Any sentiment</option>@foreach (['positive', 'neutral', 'negative', 'mixed'] as $s)<option value="{{ $s }}" @selected(request('sentiment') === $s)>{{ label($s) }}</option>@endforeach</select>
    <input type="date" name="from" value="{{ request('from') }}" class="input w-auto" aria-label="From date">
    <input type="date" name="to" value="{{ request('to') }}" class="input w-auto" aria-label="To date">
    <button class="btn-secondary">Filter</button>
    @if (request()->hasAny(['campaign', 'rating', 'sentiment', 'from', 'to']))<a href="{{ route('feedback.index') }}" class="btn-secondary">Clear</a>@endif
</form>
@include('shared.table', ['rows' => $sessions, 'columns' => [
    'Date' => fn ($s) => $s->completed_at->format('d M Y, h:i A'),
    // Name typed by the customer, or the WhatsApp client the review link was sent to.
    'Customer' => fn ($s) => new \Illuminate\Support\HtmlString(view('shared.feedback-customer', ['session' => $s])->render()),
    'Business / campaign' => fn ($s) => \App\View\Cells::business($s->campaign->profile, $s->campaign->name, 26, $s->campaign->name),
    'Rating' => fn ($s) => new \Illuminate\Support\HtmlString(view('shared.rating', ['session' => $s])->render()),
    'Product/service' => fn ($s) => \Illuminate\Support\Str::limit($s->productService?->name ?? '—', 28, '...'),
    'Review / comment' => fn ($s) => \App\View\Cells::text($s->review_text ?: $s->additional_comments, 90),
    'Went to Google' => fn ($s) => $s->google_redirected_at ? 'Yes' : 'No',
    'AI draft' => fn ($s) => $s->drafts_count ? 'Yes' : 'No',
    '' => fn ($s) => new \Illuminate\Support\HtmlString('<a href="'.e(route('feedback.show', $s)).'" class="whitespace-nowrap font-semibold text-brand-700 hover:underline" x-data @click.prevent="$dispatch(\'open-review\', { url: $el.href })">View full review</a>'),
], 'empty' => 'No feedback yet. Share your QR code to start collecting reviews.'])
@include('shared.review-modal')
@endsection
