@extends('layouts.app')
@section('title', $campaign->name)
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div><h1 class="h1">{{ $campaign->name }}</h1><div class="muted">{{ $campaign->profile->name }} · {{ badge($campaign->status) }}</div></div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('campaigns.edit', $campaign) }}" class="btn-secondary">Edit</a>
        <a href="{{ route('questionnaire.edit', $campaign) }}" class="btn-secondary">Questions</a>
        @if (in_array($campaign->status, ['draft', 'paused', 'archived']))
            <form method="POST" action="{{ route('campaigns.status', [$campaign, 'activate']) }}">@csrf<button class="btn-primary">{{ $campaign->status === 'draft' ? 'Activate' : 'Reactivate' }}</button></form>
        @endif
        @if ($campaign->status === 'active')<form method="POST" action="{{ route('campaigns.status', [$campaign, 'pause']) }}">@csrf<button class="btn-secondary">Pause</button></form>@endif
        @if ($campaign->status !== 'archived')<form method="POST" action="{{ route('campaigns.status', [$campaign, 'archive']) }}" data-confirm="Archive this campaign? The QR will stop collecting feedback but still links to Google.">@csrf<button class="btn-secondary">Archive</button></form>@endif
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card text-center">
        <img src="{{ $qr }}" alt="QR code for {{ $campaign->name }}" class="mx-auto w-56">
        <div class="mt-3 break-all text-xs text-slate-500" x-data="{ c: false }">{{ $campaign->publicUrl() }}
            <button @click="navigator.clipboard.writeText(@js($campaign->publicUrl())); c = true" class="ml-1 text-brand-700" x-text="c ? 'Copied' : 'Copy'"></button></div>
        <div class="mt-4 grid grid-cols-2 gap-2 text-sm">
            <a class="btn-secondary btn-sm" href="{{ route('campaigns.qr', [$campaign, 'png']) }}">PNG</a>
            <a class="btn-secondary btn-sm" href="{{ route('campaigns.qr', [$campaign, 'svg']) }}">SVG</a>
            <a class="btn-secondary btn-sm" href="{{ route('campaigns.qr', [$campaign, 'pdf']) }}">PDF poster</a>
            <a class="btn-secondary btn-sm" href="{{ route('campaigns.artwork', $campaign) }}">Print artwork</a>
        </div>
        @if ($campaign->status === 'active' && $current)<a href="{{ route('profiles.index') }}" class="btn mt-3 w-full bg-emerald-700 text-white">Send on WhatsApp</a>@endif
        <div class="mt-3 flex justify-center gap-3 text-sm"><a href="{{ $campaign->publicUrl() }}" target="_blank" class="text-brand-700">Test QR ↗</a><a href="{{ route('stand.preview', $campaign) }}" class="text-brand-700">Order Acrylic Stand</a></div>
    </div>

    <div class="card lg:col-span-2">
        <h2 class="h2">Subscription</h2>
        @include('customer.partials.managed-plan', ['c' => $campaign])
        @if ($subscription)
            <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                <div><dt class="muted">Plan</dt><dd class="font-semibold">{{ $subscription->snapshot('name') }}</dd></div>
                <div><dt class="muted">Status</dt><dd>{{ badge($subscription->isUsable() ? $subscription->status : 'expired') }}</dd></div>
                <div><dt class="muted">Expires</dt><dd class="font-semibold">{{ $subscription->expires_at?->format('d M Y') }}</dd></div>
                <div><dt class="muted">AI drafts left</dt><dd class="font-semibold">{{ $subscription->aiRemaining() }} / {{ $subscription->ai_allowance }}</dd></div>
            </dl>
        @elseif (! $campaign->plan_managed)
            <p class="muted mt-2">No subscription yet for this QR campaign.</p>
        @endif
        <div class="mt-6 flex flex-wrap gap-2">
            <a href="{{ route('checkout', ['plan' => 'pick', 'campaign' => $campaign->id]) }}" class="{{ $campaign->plan_managed && $campaign->plan_running ? 'btn-secondary' : 'btn-primary' }}">{{ $campaign->plan_managed ? 'Buy a plan yourself' : ($subscription && ! $subscription->is_trial ? 'Renew Now' : 'Upgrade Now') }}</a>
            @if ($current && ! $current->is_trial)<a href="{{ route('buy.ai') }}" class="btn-secondary">Buy more AI drafts</a>@endif
        </div>

        <h2 class="h2 mt-8">Live questions (v{{ $campaign->activeVersion?->version ?? '—' }})</h2>
        <ol class="mt-3 list-decimal space-y-1 pl-5 text-sm">@forelse ($campaign->activeVersion?->questions ?? [] as $q)<li>{{ $q->title }} <span class="text-slate-400">({{ label($q->type) }})</span></li>@empty<li class="list-none text-slate-400">Not published yet.</li>@endforelse</ol>
    </div>
</div>
@endsection
