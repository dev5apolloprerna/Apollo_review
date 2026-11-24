@extends('layouts.app')
@section('title', 'Enable auto-renew')
@section('content')
<div class="card mx-auto max-w-lg text-center">
    <h1 class="h1">Authorise auto-renew</h1>
    <p class="mt-3 text-slate-600">You authorise Apollo Infotech to charge <strong>{{ inr(app(\App\Services\Billing\PricingService::class)->planPrice($plan)) }}</strong> (incl. GST) every {{ $plan->duration }} {{ $plan->duration_unit }}s for “{{ $subscription->campaign->name }}”, starting {{ $subscription->expires_at->format('d M Y') }}. You can cancel anytime; we will never increase this amount without your fresh authorisation.</p>
    <button id="rzp" class="btn-primary mt-6">Authorise with Razorpay</button>
    <form id="cb" method="POST" action="{{ route('subscriptions.autorenew.confirm', $subscription) }}">@csrf
        <input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_subscription_id"><input type="hidden" name="razorpay_signature"></form>
</div>
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('rzp').onclick = () => new Razorpay({
    key: @js($key), subscription_id: @js($rzSubscriptionId), name: 'Apollo Review', description: 'Auto-renew authorisation',
    handler: (r) => { const f = document.getElementById('cb'); for (const k of ['razorpay_payment_id','razorpay_subscription_id','razorpay_signature']) f.elements[k].value = r[k]; f.submit(); },
}).open();
</script>
@endpush
@endsection
