@extends('layouts.admin')
@section('title', 'Order '.$order->number)
@section('content')
<div class="flex flex-wrap items-center justify-between gap-3"><h1 class="h1">Order {{ $order->number }}</h1>{{ badge($order->status) }}</div>
<p class="muted">{{ $order->businessAccount?->name }} · {{ label($order->channel) }} · {{ $order->purchaser_type }} · POS {{ $order->place_of_supply }} · {{ $order->is_interstate ? 'Inter-state' : 'Intra-state' }} · {{ $order->is_b2b ? 'B2B' : 'B2C' }}</p>
<form method="POST" action="{{ route('admin.refunds.store', $order) }}" class="mt-4">@csrf
<div class="overflow-x-auto rounded-xl bg-white ring-1 ring-slate-200">
<table class="table"><thead><tr><th>Item</th><th>HSN/SAC</th><th>Qty</th><th>Gross</th><th>Disc.</th><th>Taxable</th><th>GST %</th><th>CGST</th><th>SGST</th><th>IGST</th><th>Total</th>@if (auth('admin')->user()->hasPermission('refunds.manage'))<th>Refund ₹</th>@endif</tr></thead><tbody>
    @foreach ($order->items as $i)<tr><td class="whitespace-normal">{{ $i->description }}</td><td>{{ $i->hsn_sac }}</td><td>{{ $i->quantity }}</td><td>{{ inr($i->gross_amount) }}</td><td>{{ inr($i->discount_amount) }}</td><td>{{ inr($i->taxable_amount) }}</td><td>{{ $i->gst_rate }}</td><td>{{ inr($i->cgst_amount) }}</td><td>{{ inr($i->sgst_amount) }}</td><td>{{ inr($i->igst_amount) }}</td><td>{{ inr($i->total_amount) }}</td>
        @if (auth('admin')->user()->hasPermission('refunds.manage'))<td><input name="items[{{ $i->id }}]" class="input w-24 py-1" placeholder="0.00"></td>@endif</tr>@endforeach
</tbody><tfoot><tr><th colspan="10" class="text-right">Total (refunded {{ inr($order->refunded_amount) }})</th><th>{{ inr($order->total_amount) }}</th>@if (auth('admin')->user()->hasPermission('refunds.manage'))<th></th>@endif</tr></tfoot></table>
</div>
@if (auth('admin')->user()->hasPermission('refunds.manage') && in_array($order->status, ['fulfilled', 'paid', 'partially_refunded']))
    <div class="mt-3 flex flex-wrap items-center gap-2"><input name="reason" required placeholder="Refund reason" class="input w-80"><label class="flex items-center gap-1 text-sm"><input type="hidden" name="revoke_entitlement" value="0"><input type="checkbox" name="revoke_entitlement" value="1" checked> Adjust entitlement</label><button class="btn-danger btn-sm">Request refund</button></div>
@endif
</form>
<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <div class="card"><h2 class="h2">Payments</h2>@foreach ($order->payments as $p)<p class="mt-2 text-sm">{{ $p->gateway_payment_id }} · {{ $p->method }} · {{ inr($p->amount) }} · {{ badge($p->status) }} · fee {{ $p->gateway_fee !== null ? inr($p->gateway_fee) : 'n/a' }}</p>@endforeach</div>
    <div class="card"><h2 class="h2">Documents & refunds</h2>
        @if ($order->invoice)<p class="mt-2 text-sm"><a class="text-brand-700" href="{{ route('admin.invoices.pdf', $order->invoice) }}" target="_blank">{{ $order->invoice->number }}</a> · {{ badge($order->invoice->status) }}</p>
            @foreach ($order->invoice->creditNotes as $c)<p class="text-sm"><a class="text-brand-700" href="{{ route('admin.credit-notes.pdf', $c) }}" target="_blank">{{ $c->number }}</a> · {{ inr($c->total_amount) }}</p>@endforeach @endif
        @foreach ($order->refunds as $r)
            <div class="mt-2 flex items-center justify-between text-sm"><span>Refund {{ inr($r->amount) }} · {{ badge($r->status) }} · {{ $r->reason }}</span>
                @if ($r->status === 'requested' && auth('admin')->user()->hasPermission('refunds.manage'))
                    <span class="flex gap-2"><form method="POST" action="{{ route('admin.refunds.approve', $r) }}" data-confirm="Approve and send this refund to the gateway?">@csrf<button class="text-emerald-700">Approve</button></form><form method="POST" action="{{ route('admin.refunds.reject', $r) }}">@csrf<button class="text-rose-600">Reject</button></form></span>
                @endif</div>
        @endforeach
    </div>
</div>
@endsection
