@extends('layouts.app')
@section('title', 'AI Usage')
@section('content')
<h1 class="h1">AI usage</h1>
<p class="muted mb-4">Only successful drafts count against your allowance. Failed generations, QR scans and direct Google clicks never do.</p>
@include('shared.table', ['rows' => $subscriptions, 'columns' => [
    'Campaign' => fn ($s) => $s->campaign?->name, 'Plan' => fn ($s) => $s->snapshot('name'), 'Status' => fn ($s) => badge($s->isUsable() ? $s->status : 'expired'),
    'Used' => fn ($s) => $s->ai_used, 'Allowance' => fn ($s) => $s->ai_allowance, 'Remaining' => fn ($s) => $s->aiRemaining(), 'Expires' => fn ($s) => $s->expires_at?->format('d M Y'),
]])
<div class="card mt-6"><h2 class="h2">Last 30 days</h2>
    @php $usageChart = ['type' => 'bar', 'data' => ['labels' => $daily->pluck('d'), 'datasets' => [['label' => 'Successful', 'data' => $daily->pluck('ok'), 'backgroundColor' => '#4f46e5'], ['label' => 'Failed (not charged)', 'data' => $daily->pluck('failed'), 'backgroundColor' => '#cbd5e1']]]]; @endphp
    <canvas class="mt-4" height="100" data-chart="{{ json_encode($usageChart) }}"></canvas>
</div>
<a href="{{ route('buy.ai') }}" class="btn-primary mt-6">Buy additional AI allowance</a>
@endsection
