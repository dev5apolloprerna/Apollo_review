@extends('layouts.reseller')
@section('title', 'Renewals')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="h1">Customer renewals</h1>
        <p class="muted">Every renewal of your customers — paid by the customer (online or card auto-renew) or paid by you — with the commission or discount you got.</p>
    </div>
    <form class="flex flex-wrap items-end gap-2">
        <div><label class="label">From</label><input type="date" name="from" value="{{ request('from') }}" class="input"></div>
        <div><label class="label">To</label><input type="date" name="to" value="{{ request('to') }}" class="input"></div>
        <button class="btn-secondary">Filter</button>
    </form>
</div>

<div class="mb-6 grid grid-cols-2 gap-4 md:grid-cols-4">
    @include('shared.stat', ['label' => 'Renewals', 'value' => $totals['count']])
    @include('shared.stat', ['label' => 'Renewal value', 'value' => inr($totals['amount'])])
    @include('shared.stat', ['label' => 'Commission earned (net)', 'value' => inr($totals['commission'])])
    @include('shared.stat', ['label' => 'Commission on hold', 'value' => inr($totals['pending'])])
</div>

@include('shared.table', ['rows' => $items, 'columns' => [
    'Paid on' => fn ($i) => $i->order->paid_at?->format('d M Y'),
    'Customer' => fn ($i) => $i->order->businessAccount?->name,
    'Mobile' => fn ($i) => $i->order->businessAccount?->owner?->displayMobile(),
    'QR / plan' => fn ($i) => ($i->campaign?->name ?? '—').' · '.($i->meta['plan_code'] ?? ''),
    'Paid by' => fn ($i) => $i->order->purchaser_type === 'reseller' ? 'You' : 'Customer',
    'Paid via' => fn ($i) => $i->order->auto_renew_requested && $i->order->payments->firstWhere('status', 'captured') ? 'Auto-renew / card' : label($i->order->payment_method ?? 'gateway'),
    'Amount paid' => fn ($i) => inr($i->total_amount),
    'Valid until' => fn ($i) => $subscriptions->get($i->subscription_id)?->expires_at?->format('d M Y') ?? '—',
    'Commission / discount' => fn ($i) => $i->order->purchaser_type === 'reseller'
        ? (($i->meta['reseller_discount'] ?? 0) > 0 ? inr($i->meta['reseller_discount']).' discount (paid less)' : 'No discount')
        : (($c = $commissions->get($i->id)) ? inr($c->amount) : ($r->renewal_commission_enabled ? 'Not eligible' : 'Renewal commission off')),
    'Commission status' => fn ($i) => ($c = $commissions->get($i->id)) ? badge($c->status) : '—',
    'Order' => fn ($i) => $i->order->number.' '.($i->order->status !== 'fulfilled' ? '('.label($i->order->status).')' : ''),
], 'empty' => 'No renewals yet. You will be notified by email as soon as one of your customers renews.'])
<p class="help mt-3">Commission is calculated on the GST-exclusive amount and stays on hold for the standard hold period before it becomes available for payout. Refunded renewals show a reversed commission.</p>
@endsection
