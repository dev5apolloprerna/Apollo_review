@extends('layouts.app')
@section('title', 'WhatsApp Clients')
@section('content')
<div class="mb-2 flex flex-wrap items-center justify-between gap-3"><h1 class="h1">WhatsApp clients</h1>@if ($summary['can_send'])<a href="{{ route('profiles.index') }}" class="btn-primary">Share review link</a>@endif</div>
<p class="muted mb-4">Clients you sent a review link to. <a class="text-brand-700 underline" href="{{ route('whatsapp.usage') }}">{{ $summary['partner'] ? 'Message usage' : number_format($summary['available']).' messages available' }}</a></p>
@unless ($summary['can_send'])@include('shared.whatsapp-empty')@endunless
<form class="mb-4 flex max-w-md gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="Name or mobile"><button class="btn-secondary">Search</button></form>
@include('shared.table', ['rows' => $clients, 'columns' => [
    'Client' => fn ($c) => $c->name, 'Mobile' => fn ($c) => \App\Services\Whatsapp\WhatsappCloud::international($c->mobile), 'Business' => fn ($c) => $c->latestMessage?->profile?->name ?? '—',
    'Review type' => fn ($c) => \App\Models\WhatsappMessage::TYPES[$c->latestMessage?->review_type] ?? '—',
    'Status' => fn ($c) => $c->opted_out_at ? 'Replied STOP' : ($c->latestMessage ? new \Illuminate\Support\HtmlString(badge($c->latestMessage->displayStatus()).($c->latestMessage->status === 'failed' ? '<div class="mt-1 whitespace-normal break-words text-xs" style="min-width: 260px text-rose-700">'.e($c->latestMessage->failureReason()).'</div>' : ($c->latestMessage->error ? '<div class="mt-1 whitespace-normal text-xs text-slate-600" style="min-width: 260px">'.e($c->latestMessage->error).'</div>' : ''))) : '—'),
    'Link opened' => fn ($c) => $c->latestMessage?->opened_at ? 'Yes' : 'No', 'Messages' => fn ($c) => $c->messages_count, 'Last sent' => fn ($c) => $c->latestMessage?->created_at->format('d M Y, h:i A') ?? '—',
    '' => fn ($c) => new \Illuminate\Support\HtmlString('<form method="POST" action="'.e(route('whatsapp.clients.destroy', $c)).'" data-confirm="Delete this client and their message history?">'.csrf_field().method_field('DELETE').'<button class="text-sm text-rose-700 hover:underline">Delete</button></form>'),
], 'empty' => 'No clients yet. Open Business Profiles and choose “Share review link”.'])
@endsection
