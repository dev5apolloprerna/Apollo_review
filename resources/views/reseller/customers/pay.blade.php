@extends('layouts.reseller')
@section('title', 'Pay for '.$account->name)
@section('content')
<form method="POST" action="{{ route('reseller.customers.pay.store', $account->id) }}" class="card max-w-3xl space-y-5">@csrf
    <div>
        <h1 class="h1">Pay subscription / renewal for {{ $account->name }}</h1>
        <p class="muted">You pay online (card, UPI or net banking). Your product discount is taken off the price now, so no commission is added for this payment. The invoice is issued to you. The customer's QR code is activated (or extended) as soon as the payment is verified, and you can download it from the customer's setup page.</p>
    </div>

    {{-- GST is optional: without billing details the invoice uses your company profile (unregistered). --}}
    <div class="rounded-lg bg-slate-50 p-3 text-sm text-slate-700 ring-1 ring-slate-200">
        <strong>Invoice to:</strong> {{ $billTo['legal_name'] }}@if ($billTo['city']), {{ $billTo['city'] }}@endif
        @if ($billTo['gstin']) · GSTIN {{ $billTo['gstin'] }} @else · <span class="text-slate-500">without GSTIN</span> @endif
        <span class="text-slate-500">— GST details are optional. <a class="underline" href="{{ route('reseller.profile') }}">Add or change them in Profile</a>.</span>
    </div>
    @error('billing')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

    @if ($campaigns->isEmpty())
        <p class="rounded bg-amber-50 p-3 text-sm text-amber-800">This customer has no business profile / QR yet.
            <a class="font-semibold underline" href="{{ route('reseller.customers.setup', $account->id) }}">Set up the customer’s profile, services and questions</a> first, then come back to pay.</p>
    @else
    <div>
        <label class="label">QR campaign</label>
        <div class="space-y-2">
        @foreach ($campaigns as $c)
            @php $s = $c->subscription; $isRenewal = $s && ! $s->is_trial; @endphp
            <label class="flex items-center justify-between rounded-lg p-3 ring-1 ring-slate-200">
                <span><input type="radio" name="campaign_id" value="{{ $c->id }}" required class="mr-2" @checked(old('campaign_id', $selectedCampaign) == $c->id)>
                    <strong>{{ $c->name }}</strong>
                    <span class="muted">— {{ $s?->snapshot('name') ?? 'No plan yet' }}{{ $s?->expires_at ? ', '.($s->expires_at->isPast() ? 'expired ' : 'valid until ').$s->expires_at->format('d M Y') : '' }}</span>
                    @unless ($c->active_questionnaire_version_id)
                        <span class="ml-1 text-xs text-amber-700">· questions not published yet — <a class="underline" href="{{ route('reseller.customers.setup', [$account->id, 'profile' => $c->business_profile_id, 'step' => 'questions']) }}">finish setup</a></span>
                    @endunless
                </span>
                <span class="text-xs font-semibold {{ $isRenewal ? 'text-emerald-700' : 'text-slate-500' }}">{{ $isRenewal ? 'Renewal' : 'New subscription' }}</span>
            </label>
        @endforeach
        </div>
    </div>

    <div>
        <label class="label">Plan</label>
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-slate-500"><th class="py-2"></th><th class="py-2">Plan</th><th class="py-2">Customer price</th><th class="py-2">You pay — new</th><th class="py-2">You pay — renewal</th></tr></thead>
            <tbody>
            @foreach ($plans as $p)
                <tr class="border-t border-slate-100">
                    <td class="py-2"><input type="radio" name="plan_id" value="{{ $p->id }}" required @checked(old('plan_id', $selectedPlan) == $p->id)></td>
                    <td class="py-2">{{ $p->name }} <span class="muted">({{ $p->duration }} {{ $p->duration_unit }}{{ $p->duration > 1 ? 's' : '' }})</span></td>
                    <td class="py-2 text-slate-500">{{ inr($p->customer_price) }}</td>
                    <td class="py-2 font-semibold">{{ inr($p->net_new) }}</td>
                    <td class="py-2 font-semibold">{{ inr($p->net_renewal) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <p class="help mt-1">{{ gst_enabled() ? 'Prices include GST.' : 'No GST is charged.' }} The system decides whether it is a new subscription or a renewal from the QR campaign, and the exact amount is shown on the next screen before you pay.</p>
    </div>

    @error('cart')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="confirm" value="1" required> I am paying for this customer's subscription. I understand the invoice is issued to me and the payment is not refundable to the customer.</label>
    <div class="flex gap-2">
        <button class="btn bg-emerald-700 text-white">Continue to payment</button>
        <a href="{{ route('reseller.customers.show', $account->id) }}" class="btn-secondary">Cancel</a>
    </div>
    @endif
</form>
@endsection
