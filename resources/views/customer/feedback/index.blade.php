@extends('layouts.app')
@section('title', 'Customer Feedback')
@section('content')
<h1 class="h1">Private customer feedback</h1>
<p class="muted mb-4">Answers customers gave in your questionnaire. This is private feedback — not Google reviews.</p>
<form class="mb-4 flex flex-wrap gap-2">
    <select name="campaign" class="input w-auto"><option value="">All campaigns</option>@foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected(request('campaign') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="sentiment" class="input w-auto"><option value="">Any sentiment</option>@foreach (['positive', 'neutral', 'negative', 'mixed'] as $s)<option @selected(request('sentiment') === $s)>{{ $s }}</option>@endforeach</select>
    <button class="btn-secondary">Filter</button>
</form>
@include('shared.table', ['rows' => $sessions, 'columns' => [
    'Completed' => fn ($s) => $s->completed_at->format('d M Y H:i'), 'Campaign' => fn ($s) => $s->campaign->name,
    'Product/service' => fn ($s) => $s->productService?->name ?? '—', 'Language' => fn ($s) => strtoupper($s->language),
    'Sentiment' => fn ($s) => $s->sentiment ? label($s->sentiment) : '—',
], 'link' => fn ($s) => route('feedback.show', $s), 'empty' => 'No feedback yet.'])
@endsection
