@extends('layouts.app')
@section('title', 'My Subscriptions')
@section('content')
<h1 class="h1 mb-4">My subscriptions</h1>
<div class="grid gap-4 md:grid-cols-2">
    @foreach ($campaigns as $c)
        @php $s = $c->subscription; @endphp
        <div class="card">
            <div class="flex items-start justify-between"><div><div class="font-semibold">{{ $c->name }}</div><div class="muted">{{ $c->profile->name }}</div></div>{{ badge($c->plan_running ? ($s && $s->isUsable() ? $s->status : 'active') : ($s || $c->plan_managed ? 'expired' : 'none')) }}</div>
            @include('customer.partials.managed-plan', ['c' => $c])
            @if ($s)
                <dl class="mt-4 grid grid-cols-3 gap-2 text-sm">
                    <div><dt class="muted">Plan</dt><dd>{{ $s->snapshot('name') }}</dd></div>
                    <div><dt class="muted">{{ $s->starts_at?->isFuture() ? 'Starts' : 'Expires' }}</dt><dd>{{ ($s->starts_at?->isFuture() ? $s->starts_at : $s->expires_at)?->format('d M Y') }}</dd></div>
                    <div><dt class="muted">AI left</dt><dd>{{ $s->aiRemaining() }}</dd></div>
                </dl>
                <div class="mt-2 text-xs text-slate-500">Auto-renew: <strong>{{ $s->auto_renew ? 'On' : 'Off' }}</strong>@if ($s->mandate) · next debit {{ $s->mandate->next_billing_at?->format('d M Y') }} · authorised {{ inr($s->mandate->authorized_amount) }}@endif</div>
            @endif
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('checkout', ['plan' => 'pick', 'campaign' => $c->id]) }}" class="{{ $c->plan_managed && $c->plan_running ? 'btn-secondary' : 'btn-primary' }} btn-sm">{{ $c->plan_managed ? 'Buy a plan yourself' : ($s && ! $s->is_trial ? 'Renew Now' : 'Upgrade Now') }}</a>
                @if ($s && ! $c->plan_managed && ! $s->is_trial && $s->isUsable())
                    @if ($s->auto_renew)
                        <form method="POST" action="{{ route('subscriptions.autorenew.cancel', $s) }}" data-confirm="Cancel auto-renew? Access continues until expiry.">@csrf @method('DELETE')<button class="btn-secondary btn-sm">Cancel auto-renew</button></form>
                    @else
                        <form method="POST" action="{{ route('subscriptions.autorenew', $s) }}">@csrf<button class="btn-secondary btn-sm">Enable auto-renew</button></form>
                    @endif
                @endif
            </div>
        </div>
    @endforeach
</div>

<h2 class="h2 mt-10">History</h2>
@include('shared.table', ['rows' => $history, 'columns' => [
    'Campaign' => fn ($h) => $h['campaign'], 'Plan' => fn ($h) => $h['plan'], 'Source' => fn ($h) => $h['source'],
    'Start' => fn ($h) => $h['start']?->format('d M Y'), 'Expiry' => fn ($h) => $h['end']?->format('d M Y'), 'Status' => fn ($h) => badge($h['status']),
    'Extensions' => fn ($h) => $h['extensions'] ?: '—',
]])
@endsection
