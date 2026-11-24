@extends('layouts.reseller')
@section('title', 'Reseller Wallet')
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card">
        <h1 class="h2">Purchasing balance</h1>
        <div class="mt-2 text-3xl font-bold {{ $balance < $lowAlert ? 'text-amber-600' : '' }}">{{ inr($balance) }}</div>
        <p class="mt-1 text-xs text-slate-500">Closed-loop balance for buying Apollo Review products for your assigned customers. Not withdrawable or transferable.</p>
        <form method="POST" action="{{ route('reseller.wallet.topup') }}" class="mt-4 space-y-3">@csrf
            <div><label class="label">Top-up amount (₹)</label><input name="amount" required inputmode="decimal" class="input" placeholder="{{ rupees($min) }}"></div>
            <label class="flex items-start gap-2 text-xs"><input type="checkbox" name="accept" value="1" required class="mt-0.5"> I accept the <a class="underline" target="_blank" href="{{ route('policy', 'reseller-wallet-and-wholesale-purchase-policy') }}">Wallet & Wholesale Purchase Policy</a>.</label>
            <button class="btn w-full bg-emerald-700 text-white">Top up</button>
        </form>
        <a href="{{ route('reseller.wallet.statement') }}" class="btn-secondary mt-3 w-full">Download statement (XLSX)</a>
    </div>
    <div class="lg:col-span-2">
        <h2 class="h2 mb-3">Ledger</h2>
        @include('shared.table', ['rows' => $transactions, 'columns' => [
            'Date' => fn ($t) => $t->created_at->format('d M Y H:i'), 'Type' => fn ($t) => label($t->type),
            'Amount' => fn ($t) => ($t->direction === 'debit' ? '−' : '+').inr($t->amount), 'Balance after' => fn ($t) => inr($t->balance_after), 'Details' => fn ($t) => $t->reason,
        ]])
    </div>
</div>
@endsection
