@extends('layouts.app')
@section('title', $campaign->name)

@push('styles')
<style>
    /* QR campaign page (brand colours come from the panel theme) */
    .qp-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 22px; }
    .qp-sub { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 4px; color: var(--mr-muted, #80666F); }
    .qp-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .qp-card { border-radius: 20px; border: 1px solid var(--mr-border, #E2D0CA); background: var(--mr-white, #FFFDFC); box-shadow: 0 10px 30px -22px #4A1D2F66; padding: 24px; }
    .qp-grid { display: grid; grid-template-columns: minmax(0, 380px) minmax(0, 1fr); gap: 22px; align-items: start; }
    .qp-side { display: grid; gap: 22px; }
    .qp-title { margin: 0; font-size: 17px; font-weight: 800; color: var(--plum-deep, #4A1D2F); }

    /* QR */
    .qp-qr { text-align: center; }
    .qp-qr-frame { margin: 0 auto; width: 100%; max-width: 270px; padding: 3px; border-radius: 24px; background: linear-gradient(135deg, #682D43, #C58C91, #F3E8DC); box-shadow: 0 18px 40px -24px #682D4399; }
    .qp-qr-frame > div { padding: 14px; border-radius: 21px; background: #fff; }
    .qp-qr-frame img { display: block; width: 100%; height: auto; }
    .qp-scan { display: inline-flex; align-items: center; gap: 6px; margin-top: 14px; padding: 4px 12px; border-radius: 999px; background: var(--champ, #F3E8DC); color: var(--plum, #682D43); font-size: 12px; font-weight: 700; }
    .qp-url { display: flex; align-items: center; gap: 8px; margin-top: 14px; padding: 8px 8px 8px 12px; border-radius: 12px; background: var(--mr-surface, #FAF5F0); border: 1px solid #EFE2DC; text-align: left; }
    .qp-url code { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 12px; color: #6B5560; }
    .qp-copy { flex-shrink: 0; padding: 6px 12px; border-radius: 8px; border: 0; background: var(--plum, #682D43); color: #fff; font-size: 12px; font-weight: 700; cursor: pointer; }
    .qp-downloads { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 14px; }
    .qp-dl { display: flex; align-items: center; justify-content: center; gap: 6px; padding: 10px; border-radius: 12px; border: 1px solid var(--mr-border, #E2D0CA); background: #fff; color: var(--plum-deep, #4A1D2F); font-size: 13px; font-weight: 700; text-decoration: none; }
    .qp-dl:hover { background: var(--mr-surface, #FAF5F0); border-color: #C58C91; }
    .qp-wa { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 14px; padding: 13px; border: 0; border-radius: 12px; background: #047857; color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; text-decoration: none; }
    .qp-wa:hover:not(:disabled) { background: #065F46; }
    .qp-wa:disabled { opacity: .5; cursor: not-allowed; }
    .qp-links { display: flex; flex-wrap: wrap; justify-content: center; gap: 16px; margin-top: 14px; font-size: 13px; font-weight: 700; }
    .qp-links a { color: var(--plum, #682D43); text-decoration: none; }
    .qp-links a:hover { text-decoration: underline; }

    /* Subscription */
    .qp-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 16px; }
    .qp-stat { padding: 14px; border-radius: 14px; background: var(--mr-surface, #FAF5F0); border: 1px solid #EFE2DC; }
    .qp-stat dt { font-size: 11.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--mr-muted, #80666F); }
    .qp-stat dd { margin: 6px 0 0; font-size: 16px; font-weight: 800; color: var(--plum-deep, #4A1D2F); }
    .qp-meter { margin-top: 8px; height: 6px; border-radius: 999px; background: #EADDD7; overflow: hidden; }
    .qp-meter > div { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #7E3A55, #682D43); }
    .qp-buttons { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; }

    /* Live questions */
    .qp-q-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
    .qp-version { padding: 3px 10px; border-radius: 999px; background: var(--champ, #F3E8DC); color: var(--plum, #682D43); font-size: 12px; font-weight: 700; }
    .qp-questions { margin: 14px 0 0; padding: 0; list-style: none; counter-reset: q; }
    .qp-questions li { counter-increment: q; display: grid; grid-template-columns: 30px minmax(0, 1fr); gap: 10px; align-items: start; padding: 12px 0; border-top: 1px solid #F1E6E1; }
    .qp-questions li:first-child { border-top: 0; }
    .qp-questions li.is-empty { display: block; }
    .qp-questions li.is-empty::before { display: none; }
    .qp-questions li::before { content: counter(q); display: grid; place-items: center; width: 28px; height: 28px; border-radius: 9px; background: var(--mr-surface, #FAF5F0); border: 1px solid #EFE2DC; font-size: 12px; font-weight: 800; color: var(--plum, #682D43); }
    .qp-q-title { font-size: 14.5px; font-weight: 600; color: var(--plum-deep, #4A1D2F); }
    .qp-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 5px; }
    .qp-tag { padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #F4EEF0; color: #6B5560; }
    .qp-tag.good { background: #EFF8F3; color: #047857; }
    .qp-tag.average { background: #FFF7E8; color: #8A5A0B; }
    .qp-tag.poor { background: #FDECEE; color: #9F1239; }
    .qp-tag.all { background: var(--champ, #F3E8DC); color: var(--plum, #682D43); }

    @media (max-width: 1023px) { .qp-grid { grid-template-columns: 1fr; } .qp-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 640px) { .qp-card { padding: 18px 16px; } .qp-actions { width: 100%; } .qp-actions > *, .qp-actions form button { flex: 1 1 auto; } }
</style>
@endpush

@section('content')
@php
    $live = $campaign->activeVersion?->questions?->where('is_active', true)->sortBy('sort_order') ?? collect();
    $aiPct = $subscription && $subscription->ai_allowance ? min(100, (int) round(100 * $subscription->aiRemaining() / $subscription->ai_allowance)) : 0;
@endphp
<div x-data>
<div class="qp-head">
    <div>
        <h1 class="h1">{{ $campaign->name }}</h1>
        <div class="qp-sub"><span>{{ $campaign->profile->name }}</span> {{ badge($campaign->status) }}</div>
    </div>
    <div class="qp-actions">
        <a href="{{ route('campaigns.edit', $campaign) }}" class="btn-secondary">Edit</a>
        <a href="{{ route('questionnaire.edit', $campaign) }}" class="btn-secondary">Questions</a>
        @if (in_array($campaign->status, ['draft', 'paused', 'archived']))
            <form method="POST" action="{{ route('campaigns.status', [$campaign, 'activate']) }}">@csrf<button class="btn-primary">{{ $campaign->status === 'draft' ? 'Activate' : 'Reactivate' }}</button></form>
        @endif
        @if ($campaign->status === 'active')<form method="POST" action="{{ route('campaigns.status', [$campaign, 'pause']) }}">@csrf<button class="btn-secondary">Pause</button></form>@endif
        @if ($campaign->status !== 'archived')<form method="POST" action="{{ route('campaigns.status', [$campaign, 'archive']) }}" x-data @submit="confirm('Archive this campaign? The QR will stop collecting feedback but still links to Google.') || $event.preventDefault()">@csrf<button class="btn-secondary">Archive</button></form>@endif
    </div>
</div>

<div class="qp-grid">
    {{-- QR code, link, downloads, WhatsApp --}}
    <section class="qp-card qp-qr" aria-label="QR code">
        <div class="qp-qr-frame"><div><img src="{{ $qr }}" alt="QR code for {{ $campaign->name }}"></div></div>
        <span class="qp-scan">📱 Scan to leave a review</span>
        <div class="qp-url" x-data="{ c: false }">
            <code title="{{ $campaign->publicUrl() }}">{{ $campaign->publicUrl() }}</code>
            <button type="button" class="qp-copy" @click="navigator.clipboard.writeText(@js($campaign->publicUrl())); c = true; setTimeout(() => c = false, 1500)" x-text="c ? 'Copied ✓' : 'Copy link'">Copy link</button>
        </div>
        <div class="qp-downloads">
            <a class="qp-dl" href="{{ route('campaigns.qr', [$campaign, 'png']) }}">⬇ PNG</a>
            <a class="qp-dl" href="{{ route('campaigns.qr', [$campaign, 'svg']) }}">⬇ SVG</a>
            <a class="qp-dl" href="{{ route('campaigns.qr', [$campaign, 'pdf']) }}">🖨 PDF poster</a>
            <a class="qp-dl" href="{{ route('campaigns.artwork', $campaign) }}">🎨 Print artwork</a>
        </div>
        @if ($campaign->status === 'active' && $current)
            <div x-data>
                @if ($credits['can_send'])
                    <button type="button" class="qp-wa" @click="$refs.share.showModal()">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2.1-5.4A8.5 8.5 0 1 1 21 11.5z"/></svg>
                        Send on WhatsApp</button>
                @else
                    <button type="button" class="qp-wa" disabled title="{{ \App\Services\Whatsapp\WhatsappCredits::EMPTY_MESSAGE }}">Send on WhatsApp</button>
                    <p class="help mt-2">No WhatsApp messages left. <a href="{{ route('whatsapp.plans') }}" class="font-semibold text-brand-700">Buy messages</a></p>
                @endif
                @include('customer.profiles._share', ['p' => $campaign->profile, 'share' => $share, 'credits' => $credits])
            </div>
        @endif
        <div class="qp-links"><a href="{{ $campaign->publicUrl() }}" target="_blank" rel="noopener">Test QR ↗</a><a href="{{ route('stand.preview', $campaign) }}">Order acrylic stand</a></div>
    </section>

    <div class="qp-side">
        {{-- Subscription --}}
        <section class="qp-card" aria-labelledby="qp-sub-title">
            <h2 id="qp-sub-title" class="qp-title">Subscription</h2>
            @include('customer.partials.managed-plan', ['c' => $campaign])
            @if ($subscription)
                <dl class="qp-stats">
                    <div class="qp-stat"><dt>Plan</dt><dd>{{ $subscription->snapshot('name') }}</dd></div>
                    <div class="qp-stat"><dt>Status</dt><dd>{{ badge($subscription->isUsable() ? $subscription->status : 'expired') }}</dd></div>
                    <div class="qp-stat"><dt>Expires</dt><dd>{{ $subscription->expires_at?->format('d M Y') }}</dd></div>
                    <div class="qp-stat"><dt>AI drafts left</dt><dd>{{ $subscription->aiRemaining() }} / {{ $subscription->ai_allowance }}</dd>
                        <div class="qp-meter" role="progressbar" aria-label="AI drafts left" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $aiPct }}"><div style="width: {{ $aiPct }}%"></div></div></div>
                </dl>
            @elseif (! $campaign->plan_managed)
                <p class="muted mt-2">No subscription yet for this QR campaign.</p>
            @endif
            <div class="qp-buttons">
                <a href="{{ route('checkout', ['plan' => 'pick', 'campaign' => $campaign->id]) }}" class="{{ $campaign->plan_managed && $campaign->plan_running ? 'btn-secondary' : 'btn-primary' }}">{{ $campaign->plan_managed ? 'Buy a plan yourself' : ($subscription && ! $subscription->is_trial ? 'Renew Now' : 'Upgrade Now') }}</a>
                @if ($current && ! $current->is_trial)<a href="{{ route('buy.ai') }}" class="btn-secondary">Buy more AI drafts</a>@endif
            </div>
        </section>

        {{-- Live questions, with the rating each one is asked for --}}
        <section class="qp-card" aria-labelledby="qp-q-title">
            <div class="qp-q-head">
                <h2 id="qp-q-title" class="qp-title">Live questions</h2>
                <div class="flex items-center gap-3"><span class="qp-version">Version {{ $campaign->activeVersion?->version ?? '—' }}</span><a href="{{ route('questionnaire.edit', $campaign) }}" class="text-sm font-semibold text-brand-700">Edit questions →</a></div>
            </div>
            <ol class="qp-questions">
                @forelse ($live as $q)
                    <li><div>
                        <div class="qp-q-title">{{ $q->title }}</div>
                        <div class="qp-tags">
                            <span class="qp-tag">{{ label($q->type) }}</span>
                            @if (\App\Support\RatingFlow::isRatingType($q->type))<span class="qp-tag all">Overall rating</span>
                            @elseif (! $q->show_for)<span class="qp-tag all">Asked to everyone</span>
                            @else @foreach ((array) $q->show_for as $b)<span class="qp-tag {{ $b }}">{{ \App\Support\RatingFlow::describe($b) }}</span>@endforeach
                            @endif
                        </div>
                    </div></li>
                @empty
                    <li class="is-empty text-sm text-slate-400">Not published yet. <a href="{{ route('questionnaire.edit', $campaign) }}" class="font-semibold text-brand-700">Add questions</a></li>
                @endforelse
            </ol>
        </section>
    </div>
</div>
</div>
@endsection
