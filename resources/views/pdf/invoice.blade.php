@php
    $s = $invoice->supplier_snapshot; $r = $invoice->recipient_snapshot; $ship = $invoice->shipping_snapshot; $p = $invoice->payment_snapshot ?? [];
    $amt = fn ($v) => 'INR '.\App\Support\Money::format((int) $v, false);
    $states = \App\Support\Gstin::STATES;
    // GST optional: invoices issued while "Charge GST on sales" was OFF show no GST columns and are titled "Invoice"
    // (whatever title the controller passed). Old invoices (no flag) keep GST.
    $gst = $s['gst_enabled'] ?? true;
    $title = $gst ? ($title ?? 'Tax Invoice') : 'Invoice';
@endphp
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $title }} {{ $invoice->number }}</title>@include('pdf.styles')</head>
<body>
@if (! empty($screen))<div style="text-align:right;margin-bottom:8px"><button onclick="print()">Print</button></div>@endif
<table><tr>
    <td style="width:60%">
        @if (! empty($s['logo_path']) && file_exists(storage_path('app/public/'.$s['logo_path'])))<img src="{{ storage_path('app/public/'.$s['logo_path']) }}" style="height:40px"><br>@endif
        <span class="b" style="font-size:13px">{{ $s['legal_name'] }}</span>@if (! empty($s['trade_name'])) <span class="muted">({{ $s['trade_name'] }})</span>@endif<br>
        {{ $s['address'] }}<br>State: {{ $s['state'] }} ({{ $s['state_code'] }})<br>
        @if ($gst || ! empty($s['gstin']))GSTIN: {{ $s['gstin'] ?: 'Not configured' }} @endif @if (! empty($s['pan']))@if ($gst || ! empty($s['gstin']))· @endif PAN: {{ $s['pan'] }}@endif<br>
        {{ $s['billing_email'] ?? '' }} {{ $s['contact_number'] ?? '' }}
    </td>
    <td class="r"><h1>{{ $title }}</h1>
        <div class="mt">Invoice No: <span class="b">{{ $invoice->number }}</span><br>Date: {{ $invoice->issued_at->format('d-m-Y') }}<br>
        Financial year: 20{{ substr($invoice->financial_year, 0, 2) }}-{{ substr($invoice->financial_year, 2) }}<br>Order: {{ $p['order_number'] ?? $invoice->order_id }}<br>
        @if ($gst)Place of supply: {{ \App\Support\Gstin::placeName($invoice->place_of_supply) }} ({{ $invoice->place_of_supply }})<br>Reverse charge: {{ $invoice->reverse_charge ? 'Yes' : 'No' }}@endif</div>
        @if ($invoice->irn)<div class="small mt">IRN: {{ $invoice->irn }}<br>Ack No: {{ $invoice->ack_no }} · {{ $invoice->ack_date?->format('d-m-Y') }}</div>@endif
    </td>
</tr></table>
@if (empty($s['is_production_ready']))<div class="box mt" style="border-color:#f59e0b;color:#92400e">SPECIMEN — company tax profile not yet verified for live invoicing.</div>@endif

<table class="mt"><tr>
    <td class="box" style="width:50%"><span class="b">Bill to</span><br>{{ $r['legal_name'] ?? '' }}@if (! empty($r['contact_name']))<br>Attn: {{ $r['contact_name'] }}@endif<br>{{ $r['address'] ?? '' }}, {{ $r['city'] ?? '' }} {{ $r['pin_code'] ?? '' }}<br>
        State: {{ $r['state'] ?? '' }} ({{ $r['state_code'] ?? '' }})@if (! empty($r['country']) && ! \App\Support\Location::isIndia($r['country'])), {{ $r['country'] }}@endif @if (! empty($r['gstin']) || ($gst && empty($s['customer_gstin_only_if_given'])))<br>GSTIN: {{ $r['gstin'] ?: 'Unregistered' }}@endif
        @if (! empty($r['email']) || ! empty($r['mobile']))<br><span class="small">{{ $r['email'] ?? '' }}{{ ! empty($r['email']) && ! empty($r['mobile']) ? ' · ' : '' }}{{ $r['mobile'] ?? '' }}</span>@endif</td>
    <td class="box"><span class="b">Ship to</span><br>@if ($ship){{ $ship['name'] ?? '' }}<br>{{ $ship['address'] ?? '' }}, {{ $ship['city'] ?? '' }} {{ $ship['pin_code'] ?? '' }}<br>State: {{ $ship['state'] ?? '' }} ({{ $ship['state_code'] ?? '' }})@else Same as billing / online service @endif</td>
</tr></table>

<table class="grid mt">
    @if ($gst)
    <thead><tr><th>#</th><th>Description</th><th>HSN/SAC</th><th class="r">Qty</th><th class="r">Unit price</th><th class="r">Discount</th><th class="r">Taxable</th><th class="r">GST %</th>
        @if ($invoice->is_interstate)<th class="r">IGST</th>@else<th class="r">CGST</th><th class="r">SGST/UTGST</th>@endif<th class="r">Total</th></tr></thead>
    <tbody>
    @foreach ($invoice->items as $n => $i)
        <tr><td>{{ $n + 1 }}</td><td>{{ $i->description }}</td><td>{{ $i->hsn_sac }}</td><td class="r">{{ $i->quantity }}</td><td class="r">{{ $amt($i->unit_price) }}</td><td class="r">{{ $amt($i->discount_amount) }}</td><td class="r">{{ $amt($i->taxable_amount) }}</td><td class="r">{{ rtrim(rtrim($i->gst_rate, '0'), '.') }}</td>
            @if ($invoice->is_interstate)<td class="r">{{ $amt($i->igst_amount) }}<br><span class="small">@ {{ $i->igst_rate }}%</span></td>@else<td class="r">{{ $amt($i->cgst_amount) }}<br><span class="small">@ {{ $i->cgst_rate }}%</span></td><td class="r">{{ $amt($i->sgst_amount) }}<br><span class="small">@ {{ $i->sgst_rate }}%</span></td>@endif
            <td class="r">{{ $amt($i->total_amount) }}</td></tr>
    @endforeach
    </tbody>
    @else
    <thead><tr><th>#</th><th>Description</th><th class="r">Qty</th><th class="r">Unit price</th><th class="r">Discount</th><th class="r">Amount</th></tr></thead>
    <tbody>
    @foreach ($invoice->items as $n => $i)
        <tr><td>{{ $n + 1 }}</td><td>{{ $i->description }}</td><td class="r">{{ $i->quantity }}</td><td class="r">{{ $amt($i->unit_price) }}</td><td class="r">{{ $amt($i->discount_amount) }}</td><td class="r">{{ $amt($i->total_amount) }}</td></tr>
    @endforeach
    </tbody>
    @endif
</table>

<table class="mt"><tr>
    <td style="width:55%">
        <div class="box"><span class="b">Amount in words:</span> {{ $words }}</div>
        <div class="box mt small">Payment: {{ $p['status'] ?? 'Paid' }} · Method: {{ strtoupper($p['method'] ?? '') }} · Transaction ID: {{ $p['transaction_id'] ?? '—' }}<br>
            @if ($invoice->subscription_validity)Subscription validity: {{ $invoice->subscription_validity }}@endif</div>
    </td>
    <td>
        <table class="grid">
            <tr><td>Gross value</td><td class="r">{{ $amt($invoice->gross_amount) }}</td></tr>
            <tr><td>Discounts</td><td class="r">{{ $amt($invoice->discount_amount) }}</td></tr>
            @if ($gst)
                <tr><td>Taxable value</td><td class="r">{{ $amt($invoice->taxable_amount) }}</td></tr>
                @if ($invoice->is_interstate)<tr><td>IGST</td><td class="r">{{ $amt($invoice->igst_amount) }}</td></tr>@else<tr><td>CGST</td><td class="r">{{ $amt($invoice->cgst_amount) }}</td></tr><tr><td>SGST/UTGST</td><td class="r">{{ $amt($invoice->sgst_amount) }}</td></tr>@endif
            @endif
            @if ($invoice->shipping_amount)<tr><td>Shipping (included above)</td><td class="r">{{ $amt($invoice->shipping_amount) }}</td></tr>@endif
            <tr><td>Round-off</td><td class="r">{{ $amt($invoice->round_off) }}</td></tr>
            <tr><td class="b">Invoice total</td><td class="r b">{{ $amt($invoice->total_amount + $invoice->round_off) }}</td></tr>
        </table>
    </td>
</tr></table>

<table class="mt"><tr>
    <td class="small muted" style="width:60%">{{ $s['invoice_footer'] ?? '' }}<br>Status: {{ label($invoice->status) }}@if (! $gst)<br>GST not charged on this invoice.@endif @if ($invoice->signed_qr)<br>Signed QR available for e-invoice verification.@endif</td>
    <td class="r">For {{ $s['legal_name'] }}<br><br><br>{{ $s['authorized_signatory'] ?? 'Authorised Signatory' }}<br><span class="small muted">This is a computer-generated invoice.</span></td>
</tr></table>
</body></html>
