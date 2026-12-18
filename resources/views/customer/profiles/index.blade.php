@extends('layouts.app')
@section('title', 'Business Profiles')

@push('styles')
<style>
    /* Business Profiles page (brand colours come from the panel theme: --plum, --plum-deep, --champ, --mr-border …) */
    .bp-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    .bp-head p { max-width: 720px; }
    .bp-card { border-radius: 20px; border: 1px solid var(--mr-border, #E2D0CA); background: var(--mr-white, #FFFDFC); box-shadow: 0 10px 30px -22px #4A1D2F66; }

    /* WhatsApp balance */
    .bp-wa { padding: 22px 24px; margin-bottom: 22px; }
    .bp-wa-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }
    .bp-wa-title { display: flex; align-items: center; gap: 10px; margin: 0; font-size: 18px; font-weight: 800; color: var(--plum-deep, #4A1D2F); }
    .bp-wa-icon { display: grid; place-items: center; width: 38px; height: 38px; border-radius: 12px; background: #E7F6EE; color: #047857; }
    .bp-wa-links { display: flex; flex-wrap: wrap; gap: 8px; }
    .bp-pill-link { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 999px; border: 1px solid var(--mr-border, #E2D0CA); font-size: 13px; font-weight: 700; color: var(--plum, #682D43); background: #fff; text-decoration: none; }
    .bp-pill-link:hover { background: var(--mr-surface, #FAF5F0); }
    .bp-stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 18px; }
    .bp-stat { padding: 14px 16px; border-radius: 14px; background: var(--mr-surface, #FAF5F0); border: 1px solid #EFE2DC; }
    .bp-stat span { display: block; font-size: 12px; font-weight: 600; letter-spacing: .02em; color: var(--mr-muted, #80666F); text-transform: uppercase; }
    .bp-stat strong { display: block; margin-top: 4px; font-size: 26px; line-height: 1.1; font-weight: 800; color: var(--plum-deep, #4A1D2F); }
    .bp-stat.is-available { background: #EFF8F3; border-color: #CDEBDA; }
    .bp-stat.is-available strong { color: #047857; }
    .bp-meter { margin-top: 16px; height: 10px; border-radius: 999px; background: #F1E6E1; overflow: hidden; }
    .bp-meter > div { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #7E3A55, #682D43); }
    .bp-meter.is-low > div { background: linear-gradient(90deg, #E11D48, #9F1239); }
    .bp-meter-note { display: flex; justify-content: space-between; gap: 8px; margin-top: 6px; font-size: 12px; color: var(--mr-muted, #80666F); }

    /* Business card */
    .bp-biz { padding: 22px 24px; }
    .bp-biz + .bp-biz { margin-top: 18px; }
    .bp-biz-top { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 14px; }
    .bp-biz-id { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .bp-logo { position: relative; display: grid; place-items: center; flex-shrink: 0; width: 58px; height: 58px; overflow: hidden; border-radius: 16px; background: var(--champ, #F3E8DC); color: var(--plum, #682D43); font-size: 22px; font-weight: 800; border: 1px solid var(--mr-border, #E2D0CA); }
    .bp-logo img { position: absolute; inset: 0; width: 100%; height: 100%; padding: 4px; object-fit: contain; background: #fff; }
    .bp-biz-name { margin: 0; font-size: 20px; font-weight: 800; color: var(--plum-deep, #4A1D2F); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .bp-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
    .bp-chip { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; background: var(--mr-surface, #FAF5F0); border: 1px solid #EFE2DC; font-size: 12.5px; color: #5B4450; }
    .bp-chip.ok { background: #EFF8F3; border-color: #CDEBDA; color: #047857; }
    .bp-chip.warn { background: #FFF7E8; border-color: #F1DDB4; color: #8A5A0B; }
    .bp-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .bp-btn-wa { display: inline-flex; align-items: center; gap: 7px; padding: 8px 16px; border-radius: 10px; background: #047857; color: #fff; font-size: 13px; font-weight: 700; border: 0; cursor: pointer; }
    .bp-btn-wa:hover:not(:disabled) { background: #065F46; }
    .bp-btn-wa:disabled { opacity: .5; cursor: not-allowed; }

    /* QR campaigns of a business */
    .bp-qr-list { margin-top: 18px; border-top: 1px solid #EFE2DC; padding-top: 16px; }
    .bp-qr-label { margin: 0 0 10px; font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: var(--mr-muted, #80666F); }
    .bp-qr { display: grid; grid-template-columns: minmax(0, 2.2fr) minmax(0, 1fr) minmax(0, 1fr) minmax(0, 1fr) auto; align-items: center; gap: 14px; padding: 14px 16px; border-radius: 14px; background: var(--mr-surface, #FAF5F0); border: 1px solid #EFE2DC; }
    .bp-qr + .bp-qr { margin-top: 10px; }
    .bp-qr-name { font-weight: 700; color: var(--plum-deep, #4A1D2F); }
    .bp-qr-url { display: flex; align-items: center; gap: 6px; margin-top: 4px; min-width: 0; }
    .bp-qr-url code { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 11.5px; color: #8C737B; }
    .bp-copy { flex-shrink: 0; padding: 2px 8px; border-radius: 6px; border: 1px solid var(--mr-border, #E2D0CA); background: #fff; font-size: 11px; font-weight: 700; color: var(--plum, #682D43); cursor: pointer; }
    .bp-cell small { display: block; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--mr-muted, #80666F); }
    .bp-cell div { margin-top: 3px; font-size: 14px; font-weight: 600; color: var(--plum-deep, #4A1D2F); }
    .bp-qr-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 8px; }
    .bp-link { font-size: 13px; font-weight: 700; color: var(--plum, #682D43); text-decoration: none; padding: 6px 10px; border-radius: 8px; }
    .bp-link:hover { background: #fff; }
    .bp-empty { padding: 18px; border-radius: 14px; border: 1px dashed #D8BFC0; text-align: center; color: var(--mr-muted, #80666F); }

    @media (max-width: 1023px) {
        .bp-qr { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .bp-qr-main { grid-column: 1 / -1; }
        .bp-qr-actions { grid-column: 1 / -1; justify-content: flex-start; }
    }
    @media (max-width: 640px) {
        .bp-wa, .bp-biz { padding: 18px 16px; }
        .bp-stats { grid-template-columns: 1fr 1fr; }
        .bp-stat.is-available { grid-column: 1 / -1; }
        .bp-stat strong { font-size: 22px; }
        .bp-biz-name { font-size: 18px; white-space: normal; }
        .bp-actions { width: 100%; }
        .bp-actions > * { flex: 1 1 auto; justify-content: center; text-align: center; }
        .bp-qr { grid-template-columns: 1fr 1fr; }
    }
</style>
@endpush

@section('content')
<div class="bp-head">
    <div>
        <h1 class="h1">Business profiles</h1>
        <p class="muted mt-1">Each business has its own QR code and its own plan. Your first QR gets a free {{ setting('trial.days', 7) }}-day trial; other businesses need a paid plan for AI review drafting. Customers can always reach your Google review page.</p>
    </div>
    @if ($profiles->count() < $max)<a href="{{ route('business.setup.create') }}" class="btn-primary">+ Add another business</a>@endif
</div>
@error('profile')<div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</div>@enderror
@error('confirm_name')<div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-700">{{ $message }}</div>@enderror

@unless ($credits['can_send'])@include('shared.whatsapp-empty')@endunless

{{-- WhatsApp message balance: free trial messages, messages included in the plan and purchased packages. --}}
@php
    $waPct = $credits['purchased'] ? min(100, (int) round(100 * $credits['used'] / $credits['purchased'])) : 0;
    $waLow = $credits['purchased'] && $credits['available'] <= max(5, (int) ceil($credits['purchased'] * 0.1));
@endphp
<section class="bp-card bp-wa" aria-labelledby="bp-wa-title">
    <div class="bp-wa-top">
        <h2 id="bp-wa-title" class="bp-wa-title">
            <span class="bp-wa-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2.1-5.4A8.5 8.5 0 1 1 21 11.5z"/><path d="M8.5 9.5c.5 2.4 2.6 4.6 5 5l1.3-1.3 2 1-.4 1.6c-3.8.4-8.3-4-7.9-7.9l1.6-.4 1 2z"/></svg></span>
            WhatsApp messages
        </h2>
        <div class="bp-wa-links">
            <a href="{{ route('whatsapp.usage') }}" class="bp-pill-link">Message usage →</a>
            <a href="{{ route('whatsapp.plans') }}" class="bp-pill-link">Buy messages</a>
        </div>
    </div>
    <div class="bp-stats">
        <div class="bp-stat"><span>Total allocated</span><strong>{{ number_format($credits['purchased']) }}</strong></div>
        <div class="bp-stat"><span>Used</span><strong>{{ number_format($credits['used']) }}</strong></div>
        <div class="bp-stat is-available"><span>Available</span><strong>{{ number_format($credits['available']) }}</strong></div>
    </div>
    <div class="bp-meter {{ $waLow ? 'is-low' : '' }}" role="progressbar" aria-label="WhatsApp messages used" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $waPct }}"><div style="width: {{ max($waPct, $credits['used'] ? 2 : 0) }}%"></div></div>
    <div class="bp-meter-note"><span>{{ $waPct }}% used</span><span>Free trial + plan messages + purchased packages</span></div>
    @if ($credits['partner'])<p class="help mt-2">Your partner also provides WhatsApp messages for your account; those are not counted above.</p>@endif
</section>

@forelse ($profiles as $p)
    @php
        $paidRunning = $p->campaigns->filter(fn ($c) => $c->plan_running && ! $c->subscription?->is_trial)->count();
        $logo = $p->logoUrl();
        $place = collect([$p->city, $p->state])->filter()->implode(', ') ?: ($p->address ? \Illuminate\Support\Str::limit($p->address, 40) : null);
        $setupStep = \App\Http\Controllers\Customer\OnboardingController::profileNextStep($p);
    @endphp
    <section class="bp-card bp-biz" x-data="{ confirmDelete: false, typed: '' }" aria-label="{{ $p->name }}">
        <div class="bp-biz-top">
            <div class="bp-biz-id">
                <span class="bp-logo">{{ mb_strtoupper(mb_substr(trim($p->name), 0, 1)) }}@if ($logo)<img src="{{ $logo }}" alt="{{ $p->name }} logo" onerror="this.remove()">@endif</span>
                <div class="min-w-0">
                    <h2 class="bp-biz-name" title="{{ $p->name }}">{{ $p->name }}</h2>
                    <div class="bp-chips">
                        @unless ($p->is_active)<span class="bp-chip warn">Inactive</span>@endunless
                        @if ($place)<span class="bp-chip">📍 {{ $place }}</span>@endif
                        <span class="bp-chip">🛍️ {{ $p->products_services_count }} {{ $p->products_services_count === 1 ? 'product/service' : 'products/services' }}</span>
                        @if ($p->google_review_url)<span class="bp-chip ok">✓ Google link added</span>@else<span class="bp-chip warn">Google link missing</span>@endif
                    </div>
                </div>
            </div>
            <div class="bp-actions">
                @if ($setupStep < 6)
                    <a href="{{ route('business.setup.show', [$p, $setupStep]) }}" class="btn-primary btn-sm">Continue setup (step {{ \App\Http\Controllers\Customer\OnboardingController::displayNumber($setupStep) }} of {{ count(\App\Http\Controllers\Customer\OnboardingController::STEPS) }})</a>
                @endif
                @if ($credits['can_send'])
                    <button type="button" @click="$refs.share.showModal()" class="bp-btn-wa">Share review link</button>
                @else
                    <button type="button" disabled class="bp-btn-wa" title="{{ \App\Services\Whatsapp\WhatsappCredits::EMPTY_MESSAGE }}">Share review link</button>
                @endif
                <a href="{{ route('profiles.edit', $p) }}" class="btn-secondary btn-sm">Edit profile</a>
                <button type="button" @click="confirmDelete = !confirmDelete" class="btn-secondary btn-sm text-rose-600">Delete</button>
            </div>
        </div>

        @include('customer.profiles._share', ['p' => $p, 'share' => $share[$p->id], 'credits' => $credits])

        <form x-show="confirmDelete" x-cloak method="POST" action="{{ route('profiles.destroy', $p) }}" class="mt-4 space-y-2 rounded-xl bg-rose-50 p-4 text-sm text-rose-800">
            @csrf @method('DELETE')
            <p class="font-semibold">Delete “{{ $p->name }}”?</p>
            <ul class="list-disc pl-5">
                <li><strong>Everything of this business is deleted permanently</strong>: its QR code(s), questions &amp; answers, products &amp; services, all ratings, reviews and feedback ({{ $p->campaigns->sum(fn ($c) => $c->feedback_sessions_count ?? 0) }} feedback response(s)) and its logo. This cannot be undone.</li>
                <li>Printed QR codes will show a “QR code no longer active” page.</li>
                <li>Invoices and payments are kept for your tax records.</li>
                @if ($paidRunning)<li><strong>This profile has {{ $paidRunning }} active QR plan(s) still running. Plans are not refunded automatically.</strong></li>@endif
            </ul>
            <label class="label text-rose-800">Type <strong>{{ $p->name }}</strong> to confirm</label>
            <input name="confirm_name" x-model="typed" autocomplete="off" class="input" required>
            <div class="flex gap-2">
                <button class="btn-sm rounded-lg bg-rose-600 px-3 py-1.5 text-white disabled:opacity-50" :disabled="typed.trim().toLowerCase() !== @js(mb_strtolower(trim($p->name)))">Delete permanently</button>
                <button type="button" @click="confirmDelete = false; typed = ''" class="btn-secondary btn-sm">Cancel</button>
            </div>
        </form>

        <div class="bp-qr-list">
            <h3 class="bp-qr-label">QR {{ $p->campaigns->count() === 1 ? 'campaign' : 'campaigns' }}</h3>
            @forelse ($p->campaigns as $c)
                @php $s = $c->subscription; $usable = $c->plan_running; @endphp
                <div class="bp-qr">
                    <div class="bp-qr-main min-w-0">
                        <div class="bp-qr-name">{{ $c->name }}</div>
                        <div class="bp-qr-url" x-data="{ copied: false }">
                            <code title="{{ $c->publicUrl() }}">{{ $c->publicUrl() }}</code>
                            <button type="button" class="bp-copy" @click="navigator.clipboard.writeText(@js($c->publicUrl())); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                        </div>
                    </div>
                    <div class="bp-cell"><small>Status</small><div>{{ badge($c->status) }}</div></div>
                    <div class="bp-cell"><small>Plan</small>
                        <div>@if ($s){{ $s->is_trial ? 'Free trial' : $s->snapshot('name') }} {!! $usable ? '' : '<span class="badge-red">Expired</span>' !!}@elseif ($c->plan_managed)Managed by partner {!! $usable ? '' : '<span class="badge-red">Expired</span>' !!}@else<span class="text-slate-400">No plan</span>@endif</div></div>
                    <div class="bp-cell"><small>Valid till</small><div>{{ $s?->expires_at?->format('d M Y') ?? '—' }}</div></div>
                    <div class="bp-qr-actions">
                        <a href="{{ route('questionnaire.edit', $c) }}" class="bp-link">Questions</a>
                        <a href="{{ route('campaigns.show', $c) }}" class="bp-link">QR code</a>
                        @if (! $usable || $s?->is_trial)
                            <a href="{{ route('checkout', ['plan' => 'pick', 'campaign' => $c->id]) }}" class="btn-primary btn-sm">{{ $s ? ($s->is_trial ? 'Upgrade' : 'Renew') : 'Choose plan' }}</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bp-empty">No QR yet. <a href="{{ route('campaigns.create', ['profile' => $p->id]) }}" class="font-semibold text-brand-700">Create one</a></div>
            @endforelse
        </div>
    </section>
@empty
    <div class="bp-card bp-biz text-center text-slate-500">No business profile yet. <a href="{{ route('business.setup.create') }}" class="font-semibold text-brand-700">Add your business</a></div>
@endforelse
@endsection
