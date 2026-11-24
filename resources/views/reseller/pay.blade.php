@extends('layouts.reseller')
@section('title', 'Wallet top-up')
@section('content')
<div class="card mx-auto max-w-lg text-center">
    <h1 class="h1">Top up {{ inr($order->total_amount) }}</h1>
    <p class="muted">Order {{ $order->number }}. Your wallet is credited only after the payment is verified.</p>
    <button id="pay" class="btn mt-6 w-full bg-emerald-700 text-white">Pay securely</button>
    <form id="cb" method="POST" action="{{ $callback }}">@csrf<input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_signature"></form>
</div>
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('pay').onclick = () => new Razorpay({
    key: @js($checkout['key']), order_id: @js($checkout['order_id']), amount: @js($checkout['amount']), currency: 'INR', name: 'Apollo Review', description: 'Wallet top-up',
    prefill: { name: @js($user->name), email: @js($user->email) },
    handler: (r) => { const f = document.getElementById('cb'); for (const k of ['razorpay_payment_id','razorpay_order_id','razorpay_signature']) f.elements[k].value = r[k]; f.submit(); },
}).open();
</script>
@endpush
@endsection
