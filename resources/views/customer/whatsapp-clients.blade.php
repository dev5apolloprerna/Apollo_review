@extends('layouts.app')
@section('title', 'WhatsApp Clients')
@section('content')
@php
    $waBag = $errors->getBag('whatsapp');
    // Reopen the popup after a failed send from this page, with the same business selected.
    $reopen = $waBag->any() && $profiles->contains('id', (int) old('share_profile'));
    $firstProfile = $profiles->first(fn ($p) => $share[$p->id]['campaign']) ?? $profiles->first();
@endphp
<div x-data="{
        profile: @js((string) ($reopen ? old('share_profile') : $firstProfile?->id)),
        name: @js($reopen ? (string) old('client_name') : ''),
        mobile: @js($reopen ? (string) old('mobile') : ''),
        openFor(d) { if (d && d.profile) this.profile = String(d.profile); this.name = (d && d.name) || ''; this.mobile = (d && d.mobile) || ''; this.$refs.share.showModal(); },
    }" @share-link.window="openFor($event.detail)" @if ($reopen) x-init="$nextTick(() => $refs.share.showModal())" @endif>

<div class="mb-2 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">WhatsApp clients</h1>
    @if ($summary['can_send'] && $profiles->isNotEmpty())
        <button type="button" class="btn-primary" @click="openFor({ profile })">Share review link</button>
    @elseif ($profiles->isNotEmpty())
        <button type="button" disabled class="btn-primary" title="{{ \App\Services\Whatsapp\WhatsappCredits::EMPTY_MESSAGE }}">Share review link</button>
    @endif
</div>
<p class="muted mb-4">Clients you sent a review link to. <a class="text-brand-700 underline" href="{{ route('whatsapp.usage') }}">{{ $summary['partner'] ? 'Message usage' : number_format($summary['available']).' messages available' }}</a></p>
@unless ($summary['can_send'])@include('shared.whatsapp-empty')@endunless
@if ($waBag->any() && ! $reopen)<div class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800" role="alert">{{ $waBag->first() }}</div>@endif
<form class="mb-4 flex max-w-md gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="Name or mobile"><button class="btn-secondary">Search</button></form>
@include('shared.table', ['rows' => $clients, 'columns' => [
    'Client' => fn ($c) => $c->name, 'Mobile' => fn ($c) => \App\Services\Whatsapp\WhatsappCloud::international($c->mobile), 'Business' => fn ($c) => $c->latestMessage?->profile?->name ?? '—',
    'Review type' => fn ($c) => \App\Models\WhatsappMessage::TYPES[$c->latestMessage?->review_type] ?? '—',
    'Link opened' => fn ($c) => $c->latestMessage?->opened_at ? 'Yes' : 'No',
    // WhatsApp review tracking (GUID): "submitted" only after the client actually submitted the review from the link.
    'Review' => fn ($c) => $c->latestMessage
        ? new \Illuminate\Support\HtmlString(($c->latestMessage->review_status === 'completed'
            ? '<span class="badge-green">Submitted</span><div class="mt-1 text-xs text-slate-500">'.e($c->latestMessage->review_submitted_at?->format('d M Y, h:i A')).'</div>'
            : ($c->latestMessage->review_status === 'pending' ? '<span class="badge-amber">Pending</span>' : '<span class="text-xs text-slate-500">'.e($c->latestMessage->reviewStatusLabel()).'</span>'))
            .($c->reviews_submitted_count > ($c->latestMessage->review_status === 'completed' ? 1 : 0) ? '<div class="mt-1 text-xs text-slate-500">'.$c->reviews_submitted_count.' submitted in total</div>' : ''))
        : '—',
    'Messages' => fn ($c) => $c->messages_count, 'Last sent' => fn ($c) => $c->latestMessage?->created_at->format('d M Y, h:i A') ?? '—',
    // Clients cannot be deleted here; "Resend WhatsApp" sends the same business's review link again (1 credit).
    '' => fn ($c) => new \Illuminate\Support\HtmlString($c->opted_out_at
        ? '<span class="text-xs text-slate-500">Replied STOP</span>'
        : ($summary['can_send'] && $c->latestMessage
            ? '<form method="POST" class="inline" action="'.e(route('whatsapp.clients.resend', $c)).'" x-data="{ sending: false }" @submit="if (sending || ! confirm('.e(json_encode('Send the review link to '.$c->name.' again on WhatsApp? This uses 1 message credit.')).')) { $event.preventDefault(); return; } sending = true">'.csrf_field()
                .'<button class="btn btn-sm bg-emerald-700 text-white disabled:opacity-50" :disabled="sending" x-text="sending ? \'Sending…\' : \'Resend WhatsApp\'">Resend WhatsApp</button></form>'
            : '<button type="button" disabled class="btn btn-sm bg-emerald-700 text-white" title="'.e(\App\Services\Whatsapp\WhatsappCredits::EMPTY_MESSAGE).'">Resend WhatsApp</button>')),
], 'empty' => 'No clients yet. Choose “Share review link” to send the first one.'])

{{-- Share review link popup: same options and sending as on Business Profiles, without leaving this page. --}}
@if ($profiles->isNotEmpty())
<dialog x-ref="share" class="m-auto rounded-2xl p-0 shadow-xl backdrop:bg-black/50" style="width: calc(100% - 2rem); max-width: 28rem; max-height: calc(100vh - 2rem); overflow-y: auto" aria-labelledby="share-title-clients" @click.self="$el.close()">
    <div class="p-6 text-left">
        <div class="flex items-start justify-between gap-3">
            <div><h3 id="share-title-clients" class="h2">Share review link</h3><p class="muted">Send a business’s review link to a client on WhatsApp.</p></div>
            <button type="button" class="px-2 text-2xl leading-none text-slate-500" aria-label="Close" @click="$refs.share.close()">&times;</button>
        </div>
        @if ($profiles->count() > 1)
            <div class="mt-4"><label class="label" for="share-profile-clients">Business</label>
                <select id="share-profile-clients" class="input" x-model="profile">
                    @foreach ($profiles as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                </select></div>
        @endif
        @foreach ($profiles as $p)
            <div x-show="profile === '{{ $p->id }}'" @if (! $loop->first || $profiles->count() > 1) x-cloak @endif>
                @if ($profiles->count() === 1)<p class="muted mt-1">{{ $p->name }}</p>@endif
                @include('customer.profiles._share-form', ['p' => $p, 'share' => $share[$p->id], 'credits' => $summary, 'bind' => true])
            </div>
        @endforeach
    </div>
</dialog>
@endif
</div>
@endsection
