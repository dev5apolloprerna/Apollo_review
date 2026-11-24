@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@if ($trial && $trial->status === 'trial')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl bg-brand-600 p-5 text-white">
        <div>
            <div class="text-sm uppercase tracking-wide text-white/70">Free trial</div>
            <div class="mt-1 text-lg font-semibold">{{ max(0, (int) now()->diffInDays($trial->expires_at, false)) }} days left · {{ $trial->ai_allowance - $trial->ai_used }} of {{ $trial->ai_allowance }} AI drafts remaining</div>
            <div class="text-sm text-white/80">Started {{ $trial->starts_at->format('d M Y') }} · ends {{ $trial->expires_at->format('d M Y') }} or when AI drafts run out</div>
        </div>
        <a href="{{ route('checkout', ['plan' => 'pick', 'campaign' => $trial->review_campaign_id]) }}" class="btn bg-white text-brand-700">Upgrade Now</a>
    </div>
@elseif ($trial && $trial->status === 'expired' && $subscriptions->where('is_trial', false)->isEmpty())
    <div class="mb-6 flex items-center justify-between rounded-xl bg-amber-50 p-5 ring-1 ring-amber-200">
        <div><div class="font-semibold text-amber-900">Your free trial has ended</div><div class="text-sm text-amber-800">Your QR still works and customers can go straight to Google. Upgrade to re-enable AI drafts.</div></div>
        <a href="{{ route('checkout', ['plan' => 'pick', 'campaign' => $trial->review_campaign_id]) }}" class="btn-primary">Upgrade Now</a>
    </div>
@endif

<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
    @include('shared.stat', ['label' => 'QR scans', 'value' => number_format($metrics['scans'])])
    @include('shared.stat', ['label' => 'Questionnaires completed', 'value' => number_format($metrics['completions'])])
    @include('shared.stat', ['label' => 'AI drafts created', 'value' => number_format($metrics['drafts'])])
    @include('shared.stat', ['label' => 'Google link clicks', 'value' => number_format($metrics['google_clicks']), 'hint' => 'Clicks, not confirmed reviews'])
    @include('shared.stat', ['label' => 'Avg private rating', 'value' => $metrics['avg_rating'] ? $metrics['avg_rating'].' / 5' : '—'])
    @include('shared.stat', ['label' => 'AI drafts remaining', 'value' => number_format($metrics['ai_remaining'])])
    @include('shared.stat', ['label' => 'QR campaigns', 'value' => $metrics['active_campaigns'].' active / '.$metrics['campaigns']])
    @include('shared.stat', ['label' => 'Business profiles', 'value' => $metrics['profiles']])
</div>

<div class="mt-6 flex flex-wrap gap-2">
    <a href="{{ route('subscriptions.index') }}" class="btn-primary">Renew Now</a>
    <a href="{{ route('buy.qr') }}" class="btn-secondary">Buy Additional QR</a>
    <a href="{{ route('stand.index') }}" class="btn-secondary">Order Acrylic Stand</a>
    <a href="{{ route('billing.index') }}" class="btn-secondary">Download Invoice</a>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="card">
        <h2 class="h2">Subscriptions</h2>
        <ul class="mt-4 divide-y text-sm">
            @forelse ($subscriptions as $s)
                <li class="flex items-center justify-between py-2">
                    <span>{{ $s->campaign?->name }} <span class="text-slate-400">· {{ $s->snapshot('name') }}</span></span>
                    <span class="text-right">{{ badge($s->isUsable() ? $s->status : 'expired') }}<br><span class="text-xs text-slate-500">until {{ $s->expires_at?->format('d M Y') }} · auto-renew {{ $s->auto_renew ? 'on' : 'off' }}</span></span>
                </li>
            @empty
                <li class="py-4 text-slate-400">No subscriptions yet.</li>
            @endforelse
        </ul>
    </div>
    <div class="card">
        <h2 class="h2">Recent invoices</h2>
        <ul class="mt-4 divide-y text-sm">
            @forelse ($invoices as $i)
                <li class="flex justify-between py-2"><span>{{ $i->number }} · {{ $i->issued_at->format('d M Y') }}</span><a href="{{ route('billing.invoice.pdf', $i) }}" class="text-brand-700">{{ inr($i->total_amount) }} ↓</a></li>
            @empty
                <li class="py-4 text-slate-400">No invoices yet.</li>
            @endforelse
        </ul>
        <div class="mt-3 text-xs text-slate-500">Acrylic stand orders: {{ $metrics['stand_orders'] }}</div>
    </div>
</div>

@if ($reseller)
    <div class="mt-6 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900 ring-1 ring-emerald-100">Your authorised Apollo Review partner: <strong>{{ $reseller->company_name }}</strong> ({{ $reseller->email }}). You can manage partner access in Profile Settings.</div>
@endif
@endsection
