@extends('layouts.base', ['noindex' => true])
@section('title', 'Payment receipt')
@section('body')
<div class="mx-auto max-w-xl p-8">
    <div class="card">
        <div class="flex justify-between"><div class="text-xl font-bold">Payment Receipt</div><button onclick="print()" class="btn-secondary btn-sm print:hidden">Print</button></div>
        <p class="muted">This acknowledges payment received. It is not a tax invoice.</p>
        <dl class="mt-6 grid grid-cols-2 gap-3 text-sm">
            <dt class="muted">Received from</dt><dd>{{ $payment->order->billing_snapshot['legal_name'] ?? '' }}</dd>
            <dt class="muted">Amount</dt><dd class="font-bold">{{ inr($payment->amount) }}</dd>
            <dt class="muted">Date</dt><dd>{{ ($payment->captured_at ?? $payment->created_at)->format('d M Y H:i') }}</dd>
            <dt class="muted">Method</dt><dd>{{ strtoupper((string) $payment->method) }}</dd>
            <dt class="muted">Transaction ID</dt><dd>{{ $payment->gateway_payment_id }}</dd>
            <dt class="muted">Order</dt><dd>{{ $payment->order->number }}</dd>
            <dt class="muted">Tax invoice</dt><dd>{{ $payment->order->invoice?->number ?? 'Pending' }}</dd>
        </dl>
        <p class="mt-6 text-xs text-slate-400">Apollo Infotech · Apollo Review</p>
    </div>
</div>
@endsection
