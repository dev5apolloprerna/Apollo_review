@extends('layouts.admin')
@section('title', 'Payout #'.$payout->id)
@section('content')
@php $pp = $payout->reseller->payoutProfile; @endphp
<h1 class="h1">Payout #{{ $payout->id }} — {{ $payout->reseller->company_name }}</h1>
<div class="mt-4 grid gap-6 lg:grid-cols-3">
    <div class="card text-sm">
        <dl class="space-y-1"><div>Status: {{ badge($payout->status) }}</div><div>Gross commission: {{ inr($payout->gross_amount) }}</div><div>GST on commission: {{ inr($payout->gst_amount) }}</div>
            <div>TDS withheld: {{ inr($payout->tds_amount) }}</div><div class="text-lg font-bold">Net payable: {{ inr($payout->net_amount) }}</div><div>Reference: {{ $payout->payment_reference ?? '—' }}</div></dl>
        <h2 class="h2 mt-4">Bank details</h2>
        @if ($pp)<p>{{ $pp->account_holder }}<br>{{ $pp->bank_name }} · A/c {{ $pp->account_number }} · IFSC {{ $pp->ifsc }}<br>UPI {{ $pp->upi_id ?? '—' }}<br>{{ $pp->verified ? '✓ Verified' : '⚠ Not verified' }}</p>@else<p class="text-rose-600">No payout profile</p>@endif
    </div>
    @if (auth('admin')->user()->hasPermission('payouts.process') && ! in_array($payout->status, ['paid', 'rejected', 'cancelled', 'failed']))
    <form method="POST" action="{{ route('admin.payouts.transition', $payout) }}" class="card space-y-3">@csrf
        <h2 class="h2">Process</h2>
        <select name="to" class="input">@foreach (['under_review', 'approved', 'processing', 'paid', 'failed', 'rejected'] as $s)<option value="{{ $s }}">{{ label($s) }}</option>@endforeach</select>
        <input name="payment_reference" placeholder="UTR / transaction reference (required for Paid)" class="input">
        <input name="notes" placeholder="Notes" class="input">
        <button class="btn-primary">Update</button>
        <p class="help">Mark Paid only after the bank confirms. Rejected/failed payouts release the commission back to the reseller's available balance.</p>
    </form>
    @endif
</div>
<h2 class="h2 mb-3 mt-8">Included commission entries</h2>
@include('shared.table', ['rows' => $payout->commissions, 'columns' => ['Date' => fn ($c) => $c->created_at->format('d M Y'), 'Order' => fn ($c) => $c->order?->number, 'Type' => fn ($c) => label($c->entry_type), 'Amount' => fn ($c) => inr($c->amount), 'Status' => fn ($c) => badge($c->status)]])
@endsection
