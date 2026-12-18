@extends('layouts.app')
@section('title', 'Payment')
@section('content')
<div class="card mx-auto max-w-lg text-center">
    <h1 class="h1">Pay {{ inr($order->total_amount) }}</h1>
    <p class="muted mt-1">Order {{ $order->number }} · UPI, cards and net banking via Razorpay</p>
    <ul class="mt-4 text-left text-sm">@foreach ($order->items as $i)<li>• {{ $i->description }}</li>@endforeach</ul>
    <button id="pay" class="btn-primary mt-6 w-full">Pay securely</button>
    <p class="mt-3 text-xs text-slate-500">Your purchase is activated only after the payment is verified by our server.</p>
    <form id="cb" method="POST" action="{{ $callback }}">@csrf<input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_signature"></form>
</div>
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('pay').onclick = () => new Razorpay({
    key: @js($checkout['key']), order_id: @js($checkout['order_id']), amount: @js($checkout['amount']), currency: 'INR',
    name: 'Apollo Review', description: @js('Order '.$order->number),
    prefill: { name: @js($order->billing_snapshot['contact_name'] ?? $user->name), email: @js($order->billing_snapshot['email'] ?? $user->email), contact: @js($order->billing_snapshot['mobile'] ?? $user->mobile ?? '') },
    handler: (r) => { const f = document.getElementById('cb'); for (const k of ['razorpay_payment_id','razorpay_order_id','razorpay_signature']) f.elements[k].value = r[k]; f.submit(); },
}).open();
</script>
@endpush
@endsection
