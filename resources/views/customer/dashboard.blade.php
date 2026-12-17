@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

{{-- DASHBOARD PAGE INTRODUCTION --}}

<div class="mr-dashboard-welcome">

    <div class="mr-dashboard-eyebrow">

        <span aria-hidden="true">&#10022;</span>

        Business Overview

    </div>

    <h1 class="mr-dashboard-title">

        Your business at a <em>glance.</em>

    </h1>

    <p class="mr-dashboard-description">

        Track your customer feedback, review performance,
        subscriptions and business growth in one place.

    </p>

</div>

{{-- FREE TRIAL BANNER --}}

@if ($trial && $trial->status === 'trial' && $trial->isUsable())

    <div class="mr-trial-banner mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl bg-brand-600 p-5 text-white">

        <div>

            <div class="text-sm uppercase tracking-wide text-white/70">
                Free trial
            </div>

            <div class="mt-1 text-lg font-semibold">

                {{ max(0, (int) now()->diffInDays($trial->expires_at, false)) }} days left

                &middot;

                {{ $trial->ai_allowance - $trial->ai_used }} of {{ $trial->ai_allowance }} AI drafts remaining

            </div>

            <div class="text-sm text-white/80">

                Started {{ $trial->starts_at->format('d M Y') }}

                &middot;

                ends {{ $trial->expires_at->format('d M Y') }}
                or when AI drafts run out

            </div>

        </div>

        <a href="{{ route('checkout', ['plan' => 'pick', 'campaign' => $trial->review_campaign_id]) }}"
           class="mr-trial-upgrade btn bg-white text-brand-700">

            Upgrade Now

        </a>

    </div>

@endif

{{-- DASHBOARD METRICS --}}

<div class="grid grid-cols-2 gap-4 md:grid-cols-4">

    {{-- QR SCANS --}}

    <div class="mr-dashboard-stat">

        <div class="mr-dashboard-stat-icon">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <rect x="3" y="3" width="7" height="7" rx="1"/>

                <rect x="14" y="3" width="7" height="7" rx="1"/>

                <rect x="3" y="14" width="7" height="7" rx="1"/>

                <path d="M14 14h3v3h4v4h-7z"/>

            </svg>

        </div>

        @include('shared.stat', ['label' => 'QR scans', 'value' => number_format($metrics['scans'])])

    </div>

    {{-- QUESTIONNAIRES COMPLETED --}}

    <div class="mr-dashboard-stat">

        <div class="mr-dashboard-stat-icon">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <rect x="5" y="4" width="14" height="17" rx="2"/>

                <rect x="9" y="2" width="6" height="4" rx="1"/>

                <path d="m8 12 2 2 5-5M8 17h8"/>

            </svg>

        </div>

        @include('shared.stat', ['label' => 'Questionnaires completed', 'value' => number_format($metrics['completions'])])

    </div>

    {{-- AI DRAFTS CREATED --}}

    <div class="mr-dashboard-stat">

        <div class="mr-dashboard-stat-icon">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21
                         l-2.5-6.5L3 12l6.5-2.5L12 3z"/>

                <path d="M5 3v4M3 5h4M19 17v4M17 19h4"/>

            </svg>

        </div>

        @include('shared.stat', ['label' => 'AI drafts created', 'value' => number_format($metrics['drafts'])])

    </div>

    {{-- GOOGLE LINK CLICKS --}}

    <div class="mr-dashboard-stat">

        <div class="mr-dashboard-stat-icon">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="M10 13a4 4 0 0 0 6 .4l4-4a4 4 0 0 0-6-6l-2 2"/>

                <path d="M14 11a4 4 0 0 0-6-.4l-4 4a4 4 0 0 0 6 6l2-2"/>

            </svg>

        </div>

        @include('shared.stat', ['label' => 'Google link clicks', 'value' => number_format($metrics['google_clicks']), 'hint' => 'Clicks, not confirmed reviews'])

    </div>

    {{-- AVERAGE PRIVATE RATING --}}

    <div class="mr-dashboard-stat">

        <div class="mr-dashboard-stat-icon">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4
                         1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6
                         l6.2-.9L12 3z"/>

            </svg>

        </div>

        @include('shared.stat', ['label' => 'Avg private rating', 'value' => $metrics['avg_rating'] ? $metrics['avg_rating'].' / 5' : '—'])

    </div>

    {{-- AI DRAFTS REMAINING --}}

    <div class="mr-dashboard-stat">

        <div class="mr-dashboard-stat-icon">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="m13 2-9 12h7l-1 8 10-12h-7l0-8z"/>

            </svg>

        </div>

        @include('shared.stat', ['label' => 'AI drafts remaining', 'value' => number_format($metrics['ai_remaining'])])

    </div>

    {{-- QR CAMPAIGNS --}}

    <div class="mr-dashboard-stat">

        <div class="mr-dashboard-stat-icon">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3M21 16v3a2 2 0 0 1-2 2h-3"/>

                <rect x="8" y="8" width="8" height="8" rx="1"/>

            </svg>

        </div>

        @include('shared.stat', ['label' => 'QR campaigns', 'value' => $metrics['active_campaigns'].' active / '.$metrics['campaigns']])

    </div>

    {{-- BUSINESS PROFILES --}}

    <div class="mr-dashboard-stat">

        <div class="mr-dashboard-stat-icon">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <rect x="4" y="3"
                      width="16" height="18" rx="2"/>

                <path d="M9 21v-4h6v4M8 7h2m4 0h2M8 11h2m4 0h2"/>

            </svg>

        </div>

        @include('shared.stat', ['label' => 'Business profiles', 'value' => $metrics['profiles']])

    </div>

</div>

{{-- QUICK ACTIONS --}}

<div class="mt-6 flex flex-wrap gap-2">

    <a href="{{ route('subscriptions.index') }}"
       class="btn-primary">

        Renew Now

    </a>

    <a href="{{ route('buy.qr') }}"
       class="btn-secondary">

        Buy Additional QR

    </a>

    <a href="{{ route('stand.index') }}"
       class="btn-secondary">

        Order Acrylic Stand

    </a>

    <a href="{{ route('billing.index') }}"
       class="btn-secondary">

        Download Invoice

    </a>

</div>

{{-- WHATSAPP MESSAGES --}}

<div class="card mt-6">

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">

        <h2 class="h2">WhatsApp messages</h2>

        <div class="flex gap-2">
            <a href="{{ route('whatsapp.usage') }}" class="btn-secondary btn-sm">View usage</a>
            <a href="{{ route('whatsapp.plans') }}" class="btn-primary btn-sm">Purchase / Renew Plan</a>
        </div>

    </div>

    @if ($whatsapp['partner'] && ! $whatsapp['purchased'])
        <p class="muted">WhatsApp sending is enabled for your account by your partner.</p>
    @else
        @include('shared.whatsapp-usage', ['summary' => $whatsapp])
    @endif

    @unless ($whatsapp['can_send'])
        <p class="mt-3 text-sm text-rose-700">{{ \App\Services\Whatsapp\WhatsappCredits::EMPTY_MESSAGE }}</p>
    @endunless

</div>

{{-- SUBSCRIPTIONS AND INVOICES --}}

<div class="mt-6 grid gap-6 lg:grid-cols-2">

    {{-- SUBSCRIPTIONS --}}

    <div class="card">

        <div class="mr-dashboard-section-heading">

            <div class="mr-dashboard-section-icon">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <rect x="3" y="5"
                          width="18" height="14" rx="3"/>

                    <path d="M3 10h18M7 15h4"/>

                </svg>

            </div>

            <h2 class="h2">
                Subscriptions
            </h2>

        </div>

        <ul class="mt-4 divide-y text-sm">

            @forelse ($subscriptions as $s)

                <li class="flex items-center justify-between gap-3 py-3">

                    <span>

                        {{ $s->campaign?->name }}

                        <span class="text-slate-400">

                            &middot; {{ $s->snapshot('name') }}

                        </span>

                    </span>

                    <span class="text-right">

                        {{ badge($s->isUsable() ? $s->status : 'expired') }}

                        <br>

                        <span class="text-xs text-slate-500">

                            until {{ $s->expires_at?->format('d M Y') }}

                            &middot;

                            auto-renew {{ $s->auto_renew ? 'on' : 'off' }}

                        </span>

                    </span>

                </li>

            @empty

                @unless ($managed)
                <li class="py-4 text-slate-400">
                    No subscriptions yet.
                </li>
                @endunless

            @endforelse

            @if ($managed)
                <li class="py-3 text-slate-500">
                    {{ $managed }} QR {{ $managed > 1 ? 'codes are' : 'code is' }} active. The plan is managed by your partner.
                </li>
            @endif

        </ul>

    </div>

    {{-- RECENT INVOICES --}}

    <div class="card">

        <div class="mr-dashboard-section-heading">

            <div class="mr-dashboard-section-icon">

                <svg viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/>

                    <path d="M9 8h6M9 12h6M9 16h3"/>

                </svg>

            </div>

            <h2 class="h2">
                Recent invoices
            </h2>

        </div>

        <ul class="mt-4 divide-y text-sm">

            @forelse ($invoices as $i)

                <li class="flex justify-between gap-3 py-3">

                    <span>

                        {{ $i->number }}

                        &middot;

                        {{ $i->issued_at->format('d M Y') }}

                    </span>

                    <a href="{{ route('billing.invoice.pdf', $i) }}"
                       class="text-brand-700 font-semibold">

                        {{ inr($i->total_amount) }} &#8595;

                    </a>

                </li>

            @empty

                <li class="py-4 text-slate-400">
                    No invoices yet.
                </li>

            @endforelse

        </ul>

        <div class="mt-3 text-xs text-slate-500">

            Acrylic stand orders: {{ $metrics['stand_orders'] }}

        </div>

    </div>

</div>

{{-- AUTHORISED PARTNER --}}

@if ($reseller)

    <div class="mr-authorised-partner mt-6 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-900 ring-1 ring-emerald-100">

        <svg viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.7"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">

            <circle cx="12" cy="12" r="9"/>

            <path d="m8 12 3 3 5-6"/>

        </svg>

        <div>

            Your authorised My Reviews partner:

            <strong>{{ $reseller->company_name }}</strong>

            ({{ $reseller->email }}).

            You can manage partner access in Profile Settings.

        </div>

    </div>

@endif

@endsection