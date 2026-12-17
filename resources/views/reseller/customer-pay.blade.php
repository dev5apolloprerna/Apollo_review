@extends('layouts.reseller')
@section('title', 'Pay for customer')
@section('content')
<div class="card mx-auto max-w-lg">
    <h1 class="h1 text-center">Pay {{ inr($order->total_amount) }}</h1>
    <p class="muted text-center">For {{ $order->businessAccount?->name }} · Order {{ $order->number }}</p>
    <table class="mt-6 w-full text-sm">
        @foreach ($order->items as $i)
            <tr><td colspan="2" class="pb-1 font-medium">{{ $i->description }} <span class="muted">({{ label($i->item_type) }})</span></td></tr>
            <tr><td class="text-slate-500">Customer price</td><td class="text-right">{{ inr($i->gross_amount) }}</td></tr>
            @if ($i->discount_amount > 0)<tr><td class="text-slate-500">Your reseller discount</td><td class="text-right text-emerald-700">− {{ inr($i->discount_amount) }}</td></tr>@endif
            <tr><td class="text-slate-500">Taxable value</td><td class="text-right">{{ inr($i->taxable_amount) }}</td></tr>
            <tr><td class="text-slate-500">GST</td><td class="text-right">{{ inr($i->cgst_amount + $i->sgst_amount + $i->igst_amount) }}</td></tr>
        @endforeach
        <tr class="border-t font-semibold"><td class="pt-2">Total payable</td><td class="pt-2 text-right">{{ inr($order->total_amount) }}</td></tr>
    </table>
    <p class="help mt-3">{{ $order->items->contains('item_type', 'whatsapp_package') ? 'The WhatsApp messages are added to this customer' : 'The subscription is activated' }} only after the payment is verified. The tax invoice is issued to your billing details.</p>
    <button id="pay" class="btn mt-6 w-full bg-emerald-700 text-white">Pay securely</button>
    <a href="{{ route('reseller.customers.show', $order->business_account_id) }}" class="mt-3 block text-center text-sm text-slate-500 underline">Cancel</a>
    <form id="cb" method="POST" action="{{ $callback }}">@csrf<input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_signature"></form>
</div>
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('pay').onclick = () => new Razorpay({
    key: @js($checkout['key']), order_id: @js($checkout['order_id']), amount: @js($checkout['amount']), currency: 'INR', name: 'Apollo Review',
    description: @js(($order->items->contains('item_type', 'whatsapp_package') ? 'WhatsApp package for ' : 'Subscription for ').($order->businessAccount?->name ?? 'customer')),
    prefill: { name: @js($user->name), email: @js($user->email) },
    handler: (r) => { const f = document.getElementById('cb'); for (const k of ['razorpay_payment_id','razorpay_order_id','razorpay_signature']) f.elements[k].value = r[k]; f.submit(); },
}).open();
</script>
@endpush
@endsection
