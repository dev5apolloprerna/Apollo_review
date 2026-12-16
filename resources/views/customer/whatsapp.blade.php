@extends('layouts.app')
@section('title', 'Send on WhatsApp')
@section('content')
<h1 class="h1">Send review link on WhatsApp</h1>
<p class="muted mt-1">Enter your client's details. WhatsApp opens with the message ready, and you tap Send.</p>

@if ($campaigns->isEmpty())
    <div class="card mt-6 max-w-2xl">
        <h2 class="h2">No active review link yet</h2>
        <p class="muted mt-2">You need an active QR campaign with a running plan before you can send its link.</p>
        <a href="{{ route('campaigns.index') }}" class="btn-primary mt-4">Go to QR campaigns</a>
    </div>
@elseif ($templates->isEmpty())
    <div class="card mt-6 max-w-2xl">
        <h2 class="h2">No approved message yet</h2>
        <p class="muted mt-2">The WhatsApp messages are waiting for approval. Please check again soon or contact support.</p>
        <a href="{{ route('support.index') }}" class="btn-secondary mt-4">Contact support</a>
    </div>
@else
<div class="mt-6 grid gap-6 lg:grid-cols-2" x-data="whatsappSender(@js($campaigns), @js($templates), @js($selected))">
    <div class="card space-y-4">
        <div><label class="label" for="wa-campaign">Review link</label>
            <select id="wa-campaign" class="input" x-model.number="campaignId">@foreach ($campaigns as $c)<option value="{{ $c['id'] }}" @selected($c['id'] === $selected)>{{ $c['label'] }}</option>@endforeach</select></div>
        <div><label class="label" for="wa-template">Message</label>
            <select id="wa-template" class="input" x-model.number="templateId">@foreach ($templates as $t)<option value="{{ $t['id'] }}">{{ $t['label'] }}</option>@endforeach</select></div>
        <div><label class="label" for="wa-name">Client name</label><input id="wa-name" class="input" maxlength="60" autocomplete="off" x-model="name" placeholder="e.g. Priya"></div>
        <div><label class="label" for="wa-mobile">WhatsApp number</label><input id="wa-mobile" type="tel" inputmode="tel" class="input" maxlength="16" autocomplete="off" x-model="mobile" placeholder="10-digit mobile">
            <p class="mt-1 text-xs text-red-600" x-show="mobile && !number" x-cloak>Enter a valid 10-digit Indian mobile number.</p></div>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" class="mt-1 rounded" x-model="consent"> <span>This person is my client and agreed to get WhatsApp messages from my business.</span></label>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="btn bg-emerald-700 text-white disabled:opacity-50" :disabled="!ready" @click="send()">Open in WhatsApp</button>
            <button type="button" class="btn-secondary" @click="copy()" x-text="copied ? 'Copied' : 'Copy message'">Copy message</button>
        </div>
        <p class="help">Ask every client, not only happy ones, and never offer a gift or discount for a review. Google does not allow either. Client names and numbers are not saved.</p>
    </div>
    <div class="card">
        <h2 class="h2">Preview</h2>
        <div class="mt-3 whitespace-pre-line break-words rounded-xl bg-emerald-50 p-4 text-sm text-slate-800 ring-1 ring-emerald-200" x-text="message" data-testid="preview"></div>
    </div>
</div>
<script>
function whatsappSender(campaigns, templates, selected) {
    return {
        campaignId: selected, templateId: templates[0].id, name: '', mobile: '', consent: false, copied: false,
        get number() {
            // Same rules as App\Support\Mobile: 10 digits, with or without +91 / 0.
            let d = this.mobile.replace(/\D+/g, '');
            if (d.length === 12 && d.startsWith('91')) d = d.slice(2);
            else if (d.length === 11 && d.startsWith('0')) d = d.slice(1);
            return /^[6-9]\d{9}$/.test(d) ? d : null;
        },
        get ready() { return !!(this.name.trim() && this.number && this.consent); },
        get message() {
            const c = campaigns.find((x) => x.id === this.campaignId);
            const values = { customer_name: this.name.trim() || '[client name]', business_name: c.business, review_link: c.link };
            return templates.find((x) => x.id === this.templateId).body.replace(/\{\{\s*(\w+)\s*\}\}/g, (m, key) => values[key] ?? '');
        },
        send() {
            if (!this.ready) return;
            window.open('https://wa.me/91' + this.number + '?text=' + encodeURIComponent(this.message), '_blank', 'noopener');
            this.name = ''; this.mobile = ''; this.consent = false; // ready for the next client
        },
        copy() {
            navigator.clipboard.writeText(this.message).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); });
        },
    };
}
</script>
@endif
@endsection
