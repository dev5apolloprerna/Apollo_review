@extends('layouts.app')
@section('title', 'My QR Campaigns')
@section('content')
<div class="mb-4 flex justify-between"><h1 class="h1">QR campaigns</h1><div class="flex gap-2"><a href="{{ route('buy.qr') }}" class="btn-secondary">Buy additional QR</a><a href="{{ route('campaigns.create') }}" class="btn-primary">+ New campaign</a></div></div>
@include('shared.table', ['rows' => $campaigns, 'columns' => [
    'Campaign' => fn ($c) => $c->name, 'Profile' => fn ($c) => $c->profile?->name, 'Status' => fn ($c) => badge($c->status),
    'Plan' => fn ($c) => $c->subscription?->snapshot('name') ?? ($c->plan_managed ? 'Managed by partner' : '—'),
    'Expires' => fn ($c) => $c->subscription?->expires_at?->format('d M Y') ?? '—',
    'AI left' => fn ($c) => $c->subscription ? $c->subscription->aiRemaining() : '—',
], 'link' => fn ($c) => route('campaigns.show', $c), 'empty' => 'Create your first QR campaign.'])
@endsection
