@extends('layouts.app')
@section('title', 'Analytics')
@section('content')
@php
    $labels = $series->keys()->values();
    $line = fn ($type) => $series->map(fn ($r) => (int) ($r[$type] ?? 0))->values();
@endphp
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <h1 class="h1">Analytics</h1>
    <form class="flex flex-wrap gap-2">
        <select name="campaign" class="input w-auto"><option value="">All campaigns</option>@foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected(request('campaign') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto"><input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto">
        <select name="group" class="input w-auto">@foreach (['day', 'week', 'month'] as $g)<option @selected($group === $g)>{{ $g }}</option>@endforeach</select>
        <button class="btn-secondary">Apply</button>
        <a href="{{ route('analytics.export', request()->query()) }}" class="btn-secondary">Export CSV</a>
    </form>
</div>
<div class="grid grid-cols-2 gap-4 md:grid-cols-6">
    @include('shared.stat', ['label' => 'QR visits', 'value' => (int) ($totals['visit'] ?? 0)])
    @include('shared.stat', ['label' => 'Started', 'value' => (int) ($totals['started'] ?? 0)])
    @include('shared.stat', ['label' => 'Completed', 'value' => (int) ($totals['completed'] ?? 0), 'hint' => $completionRate.'% of visits'])
    @include('shared.stat', ['label' => 'AI drafts', 'value' => (int) ($totals['ai_success'] ?? 0), 'hint' => (int) ($totals['ai_failed'] ?? 0).' failed · '.(int) ($totals['regenerated'] ?? 0).' regenerations'])
    @include('shared.stat', ['label' => 'Reviews copied', 'value' => (int) ($totals['copied'] ?? 0), 'hint' => 'Where detectable'])
    @include('shared.stat', ['label' => 'Google link clicks', 'value' => (int) ($totals['google_click'] ?? 0) + (int) ($totals['direct_google_click'] ?? 0), 'hint' => $ctr.'% CTR · not confirmed reviews'])
</div>
@php
    // Chart configs are built here (not inside @json) — Blade cannot parse multi-line arrays / closures in @json.
    $activityChart = ['type' => 'line', 'data' => ['labels' => $labels, 'datasets' => [
        ['label' => 'Visits', 'data' => $line('visit'), 'borderColor' => '#4f46e5', 'tension' => .3],
        ['label' => 'Completed', 'data' => $line('completed'), 'borderColor' => '#10b981', 'tension' => .3],
        ['label' => 'AI drafts', 'data' => $line('ai_success'), 'borderColor' => '#f59e0b', 'tension' => .3],
        ['label' => 'Google clicks', 'data' => $series->map(fn ($r) => (int) ($r['google_click'] ?? 0) + (int) ($r['direct_google_click'] ?? 0))->values(), 'borderColor' => '#ef4444', 'tension' => .3],
    ]]];
    $sentimentChart = ['type' => 'doughnut', 'data' => ['labels' => $sentiment->keys()->map(fn ($k) => ucfirst((string) $k))->values(),
        'datasets' => [['data' => $sentiment->values(), 'backgroundColor' => ['#10b981', '#94a3b8', '#ef4444', '#f59e0b']]]]];
    $ratingChart = ['type' => 'bar', 'data' => ['labels' => $ratings->keys()->map(fn ($k) => $k.'★')->values(),
        'datasets' => [['label' => 'Responses', 'data' => $ratings->values(), 'backgroundColor' => '#f59e0b']]]];
@endphp
<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2"><h2 class="h2">Activity</h2>
        <canvas class="mt-4" height="120" data-chart="{{ json_encode($activityChart) }}"></canvas></div>
    <div class="card"><h2 class="h2">Sentiment (private feedback)</h2>
        <canvas class="mt-4" height="200" data-chart="{{ json_encode($sentimentChart) }}"></canvas></div>
    <div class="card"><h2 class="h2">Star rating distribution</h2>
        <canvas class="mt-4" height="200" data-chart="{{ json_encode($ratingChart) }}"></canvas></div>
    <div class="card lg:col-span-2"><h2 class="h2">By product / service</h2>
        <table class="table mt-3"><thead><tr><th>Item</th><th>Responses</th><th>Avg rating</th></tr></thead><tbody>
            @forelse ($byItem as $name => $r)<tr><td>{{ $name }}</td><td>{{ $r['count'] }}</td><td>{{ $r['avg'] }}</td></tr>@empty<tr><td colspan="3" class="text-slate-400">No data</td></tr>@endforelse
        </tbody></table></div>
</div>
<div class="card mt-6"><h2 class="h2">Question-wise responses</h2>
    <div class="mt-4 grid gap-4 md:grid-cols-2">
        @foreach ($questionStats as $q)
            <div class="rounded-lg p-4 ring-1 ring-slate-200"><div class="font-medium">{{ $q['title'] }}</div><div class="text-xs text-slate-500">{{ $q['responses'] }} responses</div>
                <ul class="mt-2 space-y-1 text-sm">@foreach (array_slice($q['counts'], 0, 8, true) as $opt => $n)<li class="flex justify-between"><span>{{ $opt }}</span><span class="text-slate-500">{{ $n }}</span></li>@endforeach</ul></div>
        @endforeach
    </div>
</div>
@endsection
