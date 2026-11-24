@extends('layouts.app')
@section('title', 'Buy Additional QR')
@section('content')
<h1 class="h1">Add a QR campaign</h1>
<p class="muted">Each QR campaign has its own subscription, AI allowance and expiry. Create the campaign first (it stays in draft), then choose a plan for it.</p>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <form method="GET" action="{{ route('checkout') }}" class="card space-y-4">
        <h2 class="h2">1. Choose the campaign</h2>
        <select name="campaign" class="input" required>@foreach ($drafts as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ $c->status }})</option>@endforeach</select>
        <p class="help">Don’t see it? <a href="{{ route('campaigns.create') }}" class="underline">Create a new campaign</a>.</p>
        <h2 class="h2">2. Choose a plan</h2>
        <div class="space-y-2">@foreach ($plans as $p)<label class="flex items-center justify-between rounded-lg p-3 ring-1 ring-slate-200"><span><input type="radio" name="plan" value="{{ $p->id }}" required class="mr-2">{{ $p->name }} <span class="text-xs text-slate-500">({{ $p->ai_allowance }} AI drafts)</span></span><strong>{{ inr($p->offer_price ?? $p->regular_price) }}</strong></label>@endforeach</div>
        <button class="btn-primary">Continue to checkout</button>
    </form>
</div>
@endsection
