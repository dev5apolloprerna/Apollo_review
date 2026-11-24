@extends('layouts.reseller')
@section('title', 'Purchase for '.$account->name)
@section('content')
<form method="POST" action="{{ route('reseller.purchase.store', $account->id) }}" class="card max-w-2xl space-y-4" x-data="{ type: 'plan' }">@csrf
    <h1 class="h1">Purchase for {{ $account->name }}</h1>
    <p class="muted">Paid from your purchasing balance ({{ inr($balance) }}) at your wholesale price. Apollo issues the tax invoice to you.</p>
    <div><label class="label">QR campaign</label><select name="campaign_id" class="input" required>@foreach ($campaigns as $c)<option value="{{ $c->id }}">{{ $c->name }} — {{ $c->subscription?->snapshot('name') ?? 'no plan' }} {{ $c->subscription?->expires_at ? '(until '.$c->subscription->expires_at->format('d M Y').')' : '' }}</option>@endforeach</select></div>
    <div class="flex gap-4 text-sm"><label><input type="radio" name="type" value="plan" x-model="type"> Subscription</label><label><input type="radio" name="type" value="ai_package" x-model="type"> AI package</label></div>
    <div x-show="type === 'plan'" class="space-y-2">@foreach ($plans as $p)<label class="flex justify-between rounded-lg p-3 ring-1 ring-slate-200"><span><input type="radio" name="item_id" value="{{ $p->id }}" :disabled="type !== 'plan'" class="mr-2">{{ $p->name }}</span><strong>{{ inr($prices->where('item_type', 'plan')->firstWhere('item_id', $p->id)?->wholesale_price) }}</strong></label>@endforeach</div>
    <div x-show="type === 'ai_package'" x-cloak class="space-y-2">@foreach ($packages as $p)<label class="flex justify-between rounded-lg p-3 ring-1 ring-slate-200"><span><input type="radio" name="item_id" value="{{ $p->id }}" :disabled="type !== 'ai_package'" class="mr-2">{{ $p->name }}</span><strong>{{ inr($prices->where('item_type', 'ai_package')->firstWhere('item_id', $p->id)?->wholesale_price) }}</strong></label>@endforeach</div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required> I confirm this purchase. The amount will be deducted from my wallet.</label>
    <div class="flex gap-2"><button class="btn bg-emerald-700 text-white">Confirm purchase</button><a href="{{ route('reseller.wallet') }}" class="btn-secondary">Top Up Wallet</a></div>
</form>
@endsection
