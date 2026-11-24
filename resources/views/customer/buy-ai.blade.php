@extends('layouts.app')
@section('title', 'Buy Additional AI Allowance')
@section('content')
<h1 class="h1">Buy additional AI drafts</h1>
<p class="muted">Credits are added to an active paid subscription. You are only charged after you confirm at checkout.</p>
@if ($campaigns->isEmpty())
    <div class="card mt-6">You need an active paid subscription first. <a href="{{ route('subscriptions.index') }}" class="text-brand-700 underline">Upgrade now</a>.</div>
@else
<form method="GET" action="{{ route('checkout') }}" class="card mt-6 max-w-xl space-y-4">
    <div><label class="label">Campaign</label><select name="campaign" class="input">@foreach ($campaigns as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
    <div class="space-y-2">@foreach ($packages as $p)<label class="flex items-center justify-between rounded-lg p-3 ring-1 ring-slate-200"><span><input type="radio" name="package" value="{{ $p->id }}" required class="mr-2">{{ $p->name }}</span><strong>{{ inr($p->price) }}</strong></label>@endforeach</div>
    <button class="btn-primary">Continue to checkout</button>
</form>
@endif
@endsection
