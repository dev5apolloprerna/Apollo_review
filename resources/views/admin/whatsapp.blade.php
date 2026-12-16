@extends('layouts.admin')
@section('title', 'WhatsApp Clients')
@section('content')
<div class="card mb-6">
    <h2 class="h2">Connection</h2>
    @if ($problem)
        <p class="mt-2 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $problem }}</p>
    @elseif ($template['status'] === 'UNCHECKED')
        <p class="mt-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Will send template “{{ $template['name'] }}” ({{ $template['language'] }}). The token is not allowed to read the template, so its approval and button could not be checked. Send a test message to your own number.</p>
    @else
        <p class="mt-2 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">Ready to send. Meta template “{{ $template['name'] }}” ({{ $template['language'] }}) is approved.</p>
    @endif
    @if (strtoupper($template['category'] ?? '') === 'MARKETING')
        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Template category: <strong>Marketing</strong>. WhatsApp limits how many marketing messages each person receives, so some people may not get this message (code 131049) even though the number is correct.</p>
    @endif
    @if ($health)
        <div class="mt-3 rounded-lg p-3 text-sm {{ $health['status'] === 'AVAILABLE' ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800' }}">
            <p>Messages come from <strong>{{ $health['number'] ?? 'unknown number' }}</strong>{{ $health['name'] ? ' ('.$health['name'].')' : '' }}. Meta account check: <strong>{{ label(strtolower($health['status'])) }}</strong>{{ $health['quality'] ? '. Quality: '.label(strtolower($health['quality'])) : '' }}.</p>
            @foreach ($health['problems'] as $p)<p class="mt-1">{{ $p }}</p>@endforeach
        </div>
    @elseif ($healthProblem)
        <p class="mt-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">Meta account check failed: {{ $healthProblem }}</p>
    @endif
    @if ($reports)
        <p class="mt-3 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800">Delivery reports are arriving from Meta.</p>
    @else
        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">No delivery report received yet, so messages stay on “Awaiting Delivery” and the reason for a failed delivery is not known. In the Meta app open WhatsApp → Configuration, set the callback URL <strong>{{ route('webhooks.whatsapp') }}</strong> with your WHATSAPP_VERIFY_TOKEN, and subscribe to “messages”.
            @if (blank(config('whatsapp.meta.verify_token')) || blank(config('whatsapp.meta.app_secret')))<strong>Missing in .env: {{ implode(', ', array_filter([blank(config('whatsapp.meta.verify_token')) ? 'WHATSAPP_VERIFY_TOKEN' : null, blank(config('whatsapp.meta.app_secret')) ? 'WHATSAPP_APP_SECRET' : null])) }}.</strong>@endif</p>
    @endif
    @if ($template)
        <div class="mt-3 max-w-md whitespace-pre-line rounded-xl bg-slate-50 p-4 text-sm ring-1 ring-slate-200">@foreach ($template['components'] as $c){{ $c['text'] ?? collect($c['buttons'] ?? [])->map(fn ($b) => '['.($b['text'] ?? '').'] '.($b['url'] ?? ''))->implode("\n") }}

@endforeach</div>
    @endif
</div>
<div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Clients and messages</h1>
    <form class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="Name or mobile"><button class="btn-secondary">Search</button></form></div>
@include('shared.table', ['rows' => $messages, 'columns' => [
    'Client' => fn ($m) => $m->client->name, 'Mobile' => fn ($m) => \App\Services\Whatsapp\WhatsappCloud::international($m->client->mobile), 'Customer account' => fn ($m) => $m->client->businessAccount?->name, 'Business profile' => fn ($m) => $m->profile?->name,
    'Review type' => fn ($m) => \App\Models\WhatsappMessage::TYPES[$m->review_type] ?? $m->review_type, 'Status' => fn ($m) => badge($m->displayStatus()), 'Link opened' => fn ($m) => $m->opened_at?->format('d M Y, h:i A') ?? '—',
    'Sent on' => fn ($m) => $m->created_at->format('d M Y, h:i A'), 'Error' => fn ($m) => $m->error ? trim($m->error_code.' '.$m->error) : '—',
], 'empty' => 'No WhatsApp messages yet.'])
@endsection
