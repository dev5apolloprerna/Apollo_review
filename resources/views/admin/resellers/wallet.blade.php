@extends('layouts.admin')
@section('title', 'Wallet — '.$r->company_name)
@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card">
        <h1 class="h2">{{ $r->company_name }}</h1><div class="mt-2 text-3xl font-bold">{{ inr($balance) }}</div>
        @if (auth('admin')->user()->hasPermission('wallets.adjust'))
        <form method="POST" action="{{ route('admin.wallets.adjust', $r) }}" class="mt-4 space-y-2" data-confirm="Post this wallet adjustment? It cannot be edited afterwards.">@csrf
            <h2 class="font-semibold">Adjustment</h2>
            <select name="direction" class="input"><option value="credit">Credit</option><option value="debit">Debit</option></select>
            <input name="amount" required placeholder="Amount ₹" class="input"><input name="supporting_reference" required placeholder="Supporting reference" class="input"><input name="reason" required placeholder="Reason" class="input">
            <button class="btn-secondary btn-sm">Post adjustment</button>
        </form>
        @endif
    </div>
    <div class="lg:col-span-2">
        @include('shared.table', ['rows' => $tx, 'columns' => [
            'Date' => fn ($t) => $t->created_at->format('d M Y H:i'), 'Type' => fn ($t) => label($t->type), 'Amount' => fn ($t) => ($t->direction === 'debit' ? '−' : '+').inr($t->amount),
            'Balance' => fn ($t) => inr($t->balance_after), 'Reason' => fn ($t) => $t->reason, 'Ref' => fn ($t) => $t->supporting_reference ?? '', 'Admin' => fn ($t) => $t->admin_id ? '#'.$t->admin_id : '',
        ]])
    </div>
</div>
@endsection
