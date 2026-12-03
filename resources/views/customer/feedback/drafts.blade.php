@extends('layouts.app')
@section('title', 'Review Draft Activity')
@section('content')
<h1 class="h1">AI review draft activity</h1>
<p class="muted mb-4">AI drafts created for your customers. These are drafts, not confirmed Google reviews.</p>
@include('shared.table', ['rows' => $drafts, 'columns' => [
    'Created' => fn ($d) => $d->created_at->format('d M Y H:i'), 'Campaign' => fn ($d) => \Illuminate\Support\Str::limit($d->session->campaign->name, 30, '...'),
    'Attempt' => fn ($d) => $d->attempt, 'Language' => fn ($d) => strtoupper($d->language), 'Draft' => fn ($d) => \App\View\Cells::text($d->content, 90),
], 'link' => fn ($d) => route('feedback.show', $d->session)])
@endsection
