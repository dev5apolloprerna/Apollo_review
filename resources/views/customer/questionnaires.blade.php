@extends('layouts.app')
@section('title', 'Questions & Rating Flow')
@section('content')
<h1 class="h1">Questions &amp; rating flow</h1>
<p class="muted mb-4">Each QR campaign has its own questions. Choose a campaign to edit its questions and the follow-up questions for poor, average and good ratings.</p>
@include('shared.table', ['rows' => $campaigns, 'columns' => [
    'Campaign' => fn ($c) => $c->name,
    'Business profile' => fn ($c) => $c->profile?->name ?? '—',
    'Status' => fn ($c) => badge($c->status),
    'Published questions' => fn ($c) => $c->activeVersion ? 'v'.$c->activeVersion->version : 'Not published',
    'Feedback received' => fn ($c) => $c->feedback_sessions_count,
], 'link' => fn ($c) => route('questionnaire.edit', $c), 'empty' => 'Create a QR campaign first — then add its questions here.'])
<div class="mt-4"><a href="{{ route('campaigns.create') }}" class="btn-secondary">+ New QR campaign</a></div>
@endsection
