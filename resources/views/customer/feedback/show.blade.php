@extends('layouts.app')
@section('title', 'Feedback')
@section('content')
<a href="{{ route('feedback.index') }}" class="text-sm text-brand-700">← All feedback</a>
<div class="mt-3 grid gap-6 lg:grid-cols-2">
    <div class="card">
        <h1 class="h2">Answers</h1>
        <div class="muted">{{ $session->campaign->name }} · {{ $session->completed_at?->format('d M Y H:i') }} · {{ $session->productService?->name }}</div>
        <dl class="mt-4 space-y-3">
            @foreach ($session->answers as $a)
                <div><dt class="text-sm text-slate-500">{{ $a->question->title }}</dt><dd class="font-medium">{{ is_array($a->value) ? implode(', ', $a->value) : $a->value }}@if ($a->other_text) — “{{ $a->other_text }}”@endif</dd></div>
            @endforeach
            @if ($session->additional_comments)<div><dt class="text-sm text-slate-500">Additional comments</dt><dd>{{ $session->additional_comments }}</dd></div>@endif
        </dl>
    </div>
    <div class="card">
        <h2 class="h2">AI drafts generated</h2>
        <p class="muted">Drafts are suggestions. Whether the customer posted a review on Google is not known to Apollo Review.</p>
        @forelse ($session->drafts as $d)<blockquote class="mt-3 rounded-lg bg-slate-50 p-3 text-sm">#{{ $d->attempt }} — {{ $d->content }}</blockquote>@empty<p class="mt-3 text-sm text-slate-400">No AI draft was generated.</p>@endforelse
    </div>
</div>
@endsection
