@extends('layouts.app')
@section('title', 'Order '.$order->number)

@push('head')
<style>
    .od { --plum: #682D43; --plum-deep: #4A1D2F; --line: #EADDD7; --soft: #FAF5F0; --muted: #78636B; color: var(--plum-deep); }
    .od *, .od *::before, .od *::after { box-sizing: border-box; }
    .od-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px; margin-bottom: 22px; }
    .od-back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 700; color: var(--plum); text-decoration: none; margin-bottom: 8px; }
    .od-back:hover { text-decoration: underline; }
    .od-title { margin: 0; font-size: clamp(22px, 2.6vw, 30px); font-weight: 800; letter-spacing: -.4px; line-height: 1.2; overflow-wrap: anywhere; }
    .od-sub { margin-top: 4px; font-size: 13px; color: var(--muted); }
    .od-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr); gap: 20px; align-items: start; }
    .od-grid > * { min-width: 0; }
    .od-card { background: #FFFDFC; border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 10px 30px rgba(74, 29, 47, .05); }
    .od-card + .od-card { margin-top: 20px; }
    .od-card h2 { margin: 0 0 14px; font-size: 15px; font-weight: 800; }
    .od-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 6px 18px; padding: 16px 0; border-top: 1px solid var(--line); }
    .od-item:first-of-type { border-top: 0; padding-top: 4px; }
    .od-item-name { font-weight: 700; font-size: 14.5px; line-height: 1.5; overflow-wrap: anywhere; }
    .od-item-meta { display: flex; flex-wrap: wrap; gap: 6px 14px; font-size: 12.5px; color: var(--muted); }
    .od-item-total { font-weight: 800; font-size: 15px; text-align: right; white-space: nowrap; }
    .od-sum { margin-top: 8px; padding-top: 14px; border-top: 1px dashed #D8C3BF; display: grid; gap: 8px; font-size: 13.5px; }
    .od-sum div { display: flex; justify-content: space-between; gap: 12px; }
    .od-sum dt { color: var(--muted); }
    .od-sum dd { margin: 0; font-weight: 600; white-space: nowrap; }
    .od-sum .od-total { margin-top: 6px; padding: 12px 14px; border-radius: 12px; background: var(--soft); font-size: 16px; }
    .od-sum .od-total dt { color: var(--plum-deep); font-weight: 800; }
    .od-sum .od-total dd { font-weight: 800; color: var(--plum); }
    .od-rows { display: grid; gap: 10px; font-size: 13.5px; margin: 0; }
    .od-rows div { display: flex; justify-content: space-between; gap: 12px; }
    .od-rows dt { color: var(--muted); }
    .od-rows dd { margin: 0; font-weight: 600; text-align: right; overflow-wrap: anywhere; }
    .od-btn { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; min-height: 44px; margin-top: 14px; padding: 10px 16px; border-radius: 11px; background: var(--plum); color: #fff !important; font-weight: 700; font-size: 14px; text-decoration: none; }
    .od-btn:hover { background: var(--plum-deep); }
    .od-btn.ghost { background: #FFFDFC; color: var(--plum) !important; border: 1px solid #DCCAC5; }
    .od-btn.ghost:hover { background: #F3E8DC; }
    .od-note { margin-bottom: 20px; padding: 14px 16px; border-radius: 12px; font-size: 13.5px; line-height: 1.6; }
    .od-note.warn { background: #FFF7E8; border: 1px solid #F1DDB4; color: #7A5212; }
    .od-note a { font-weight: 700; color: inherit; text-decoration: underline; }
    .od-addr { font-size: 13px; line-height: 1.6; color: var(--muted); margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--line); }
    .od-addr strong { color: var(--plum-deep); }
    @media (max-width: 1000px) { .od-grid { grid-template-columns: 1fr; } }
    @media (max-width: 560px) {
        .od-card { padding: 16px; border-radius: 14px; }
        .od-item { grid-template-columns: 1fr; }
        .od-item-total { text-align: left; }
    }
</style>
@endpush

@section('content')
@php
    $gst = fn ($x) => (int) $x->cgst_amount + (int) $x->sgst_amount + (int) $x->igst_amount;
    $bill = (array) ($order->billing_snapshot ?? []);
    $paid = $order->payments->firstWhere('status', 'captured') ?? $order->payments->sortByDesc('id')->first();
    $refunded = (int) $order->refunded_amount;
@endphp
<div class="od">
    <div class="od-head">
        <div>
            <a href="{{ route('orders.index') }}" class="od-back">&#8592; My orders</a>
            <h1 class="od-title">Order {{ $order->number }}</h1>
            <div class="od-sub">Placed on {{ $order->created_at?->format('d M Y, h:i A') }}@if ($order->paid_at) · Paid on {{ $order->paid_at->format('d M Y, h:i A') }}@endif</div>
        </div>
        <div>{{ badge($order->status) }}</div>
    </div>

    @if ($order->status === 'pending_payment')
        <div class="od-note warn">Awaiting payment confirmation. If you have paid, this page updates automatically once the gateway confirms.
            <a href="{{ route('orders.pay', $order) }}">Pay now</a> · <a href="{{ route('orders.show', $order) }}">Refresh</a></div>
    @endif

    <div class="od-grid">
        {{-- Items + price summary --}}
        <div>
            <section class="od-card">
                <h2>Items</h2>
                @foreach ($order->items as $i)
                    <div class="od-item">
                        <div>
                            <div class="od-item-name">{{ $i->description }}</div>
                            <div class="od-item-meta">
                                <span>Qty {{ $i->quantity }}</span>
                                <span>Taxable {{ inr($i->taxable_amount) }}</span>
                                <span>GST{{ (float) $i->gst_rate ? ' '.rtrim(rtrim(number_format((float) $i->gst_rate, 2), '0'), '.').'%' : '' }} {{ inr($gst($i)) }}</span>
                                @if ($i->hsn_sac)<span>SAC/HSN {{ $i->hsn_sac }}</span>@endif
                            </div>
                        </div>
                        <div class="od-item-total">{{ inr($i->total_amount) }}</div>
                    </div>
                @endforeach

                <dl class="od-sum">
                    @if ((int) $order->discount_amount > 0)
                        <div><dt>Subtotal</dt><dd>{{ inr($order->gross_amount) }}</dd></div>
                        <div><dt>Discount</dt><dd>− {{ inr($order->discount_amount) }}</dd></div>
                    @endif
                    <div><dt>Taxable amount</dt><dd>{{ inr($order->taxable_amount) }}</dd></div>
                    @if ($order->is_interstate)
                        <div><dt>IGST</dt><dd>{{ inr($order->igst_amount) }}</dd></div>
                    @else
                        <div><dt>CGST</dt><dd>{{ inr($order->cgst_amount) }}</dd></div>
                        <div><dt>SGST</dt><dd>{{ inr($order->sgst_amount) }}</dd></div>
                    @endif
                    @if ((int) $order->shipping_amount > 0)
                        <div><dt>Shipping</dt><dd>{{ inr($order->shipping_amount) }}</dd></div>
                    @endif
                    <div class="od-total"><dt>Total {{ in_array($order->status, ['paid', 'fulfilled', 'partially_refunded', 'refunded'], true) ? 'paid' : 'payable' }}</dt><dd>{{ inr($order->total_amount) }}</dd></div>
                    @if ($refunded > 0)
                        <div><dt>Refunded</dt><dd>− {{ inr($refunded) }}</dd></div>
                    @endif
                </dl>
            </section>

            @if ($order->physicalOrder)
                <section class="od-card">
                    <h2>Delivery</h2>
                    <div>{{ badge($order->physicalOrder->status) }}</div>
                    @forelse ($order->physicalOrder->shipments as $s)
                        <dl class="od-rows" style="margin-top:14px">
                            <div><dt>Courier</dt><dd>{{ $s->courier ?: '—' }}</dd></div>
                            <div><dt>Tracking</dt><dd>{{ $s->tracking_number ?: '—' }} @if ($s->tracking_url)<a href="{{ $s->tracking_url }}" target="_blank" rel="noopener" style="color:#682D43">Track ↗</a>@endif</dd></div>
                            <div><dt>Dispatched</dt><dd>{{ $s->dispatched_on?->format('d M Y') ?? '—' }}</dd></div>
                            <div><dt>Estimated delivery</dt><dd>{{ $s->estimated_delivery?->format('d M Y') ?? '—' }}</dd></div>
                            <div><dt>Delivered</dt><dd>{{ $s->delivered_on?->format('d M Y') ?? '—' }}</dd></div>
                        </dl>
                    @empty
                        <p class="od-sub" style="margin-top:10px">Not dispatched yet. Tracking details will appear here.</p>
                    @endforelse
                </section>
            @endif
        </div>

        {{-- Payment, invoice and billing details --}}
        <aside>
            <section class="od-card">
                <h2>Payment</h2>
                <dl class="od-rows">
                    <div><dt>Status</dt><dd>{{ badge($order->status) }}</dd></div>
                    <div><dt>Amount</dt><dd>{{ inr($order->total_amount) }}</dd></div>
                    @if ($paid)
                        <div><dt>Method</dt><dd>{{ ['upi' => 'UPI', 'card' => 'Card', 'netbanking' => 'Net banking', 'wallet' => 'Wallet', 'emi' => 'EMI'][$paid->method] ?? ucfirst($paid->method ?: $paid->gateway) }}</dd></div>
                        <div><dt>Payment ID</dt><dd style="font-family:ui-monospace,monospace;font-size:12px">{{ $paid->gateway_payment_id }}</dd></div>
                    @elseif ($order->payment_method !== 'gateway')
                        <div><dt>Method</dt><dd>{{ ucfirst($order->payment_method) }}</dd></div>
                    @endif
                    @if ($order->paid_at)<div><dt>Paid on</dt><dd>{{ $order->paid_at->format('d M Y') }}</dd></div>@endif
                </dl>
                @if ($order->invoice)
                    <a href="{{ route('billing.invoice.pdf', $order->invoice) }}" class="od-btn">&#8681; Download tax invoice</a>
                    <div class="od-sub" style="text-align:center">Invoice {{ $order->invoice->number }}</div>
                @endif
                <a href="{{ route('billing.index') }}" class="od-btn ghost">All invoices</a>
            </section>

            @if (! empty($bill['legal_name']))
                <section class="od-card">
                    <h2>Billed to</h2>
                    <div class="od-addr" style="margin-top:0;padding-top:0;border-top:0">
                        <strong>{{ $bill['legal_name'] }}</strong><br>
                        @if (! empty($bill['contact_name']))Contact: {{ $bill['contact_name'] }}<br>@endif
                        @if (! empty($bill['gstin']))GSTIN: {{ $bill['gstin'] }}<br>@endif
                        {{ collect([$bill['address'] ?? null, $bill['city'] ?? null, $bill['state'] ?? null, $bill['pin_code'] ?? null])->filter()->implode(', ') }}
                        @if (! empty($bill['email']))<br>{{ $bill['email'] }}@endif
                        @if (! empty($bill['mobile']))<br>{{ $bill['mobile'] }}@endif
                    </div>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
