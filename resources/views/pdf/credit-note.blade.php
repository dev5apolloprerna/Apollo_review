<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Credit Note {{ $cn->number }}</title>@include('pdf.styles')</head>
<body>
@php $s = $cn->supplier_snapshot; $r = $cn->recipient_snapshot; $amt = fn ($v) => 'INR '.\App\Support\Money::format((int) $v, false); @endphp
<table><tr>
    <td><span class="b" style="font-size:13px">{{ $s['legal_name'] }}</span><br>{{ $s['address'] }}<br>State: {{ $s['state'] }} ({{ $s['state_code'] }}) · GSTIN: {{ $s['gstin'] ?: 'Not configured' }}</td>
    <td class="r"><h1>{{ $cn->is_gst_adjustment ? 'Credit Note' : 'Commercial Credit' }}</h1>No: <span class="b">{{ $cn->number }}</span><br>Date: {{ $cn->issued_at->format('d-m-Y') }}<br>
        Against invoice: {{ $cn->invoice->number }} dated {{ $cn->invoice->issued_at->format('d-m-Y') }}<br>Place of supply: {{ $cn->invoice->place_of_supply }}</td>
</tr></table>
<div class="box mt"><span class="b">Recipient:</span> {{ $r['legal_name'] ?? '' }}, {{ $r['address'] ?? '' }}, {{ $r['city'] ?? '' }} · State {{ $r['state_code'] ?? '' }}@if (! empty($r['gstin']) || empty($s['customer_gstin_only_if_given'])) · GSTIN {{ $r['gstin'] ?: 'Unregistered' }}@endif</div>
<div class="box mt"><span class="b">Reason:</span> {{ $cn->reason }} · Refund reference #{{ $cn->refund_id }}</div>
<table class="grid mt"><thead><tr><th>Description</th><th>HSN/SAC</th><th class="r">GST %</th><th class="r">Taxable</th><th class="r">CGST</th><th class="r">SGST/UTGST</th><th class="r">IGST</th><th class="r">Total</th></tr></thead><tbody>
    @foreach ($cn->items as $i)<tr><td>{{ $i->description }}</td><td>{{ $i->hsn_sac }}</td><td class="r">{{ $i->gst_rate }}</td><td class="r">{{ $amt($i->taxable_amount) }}</td><td class="r">{{ $amt($i->cgst_amount) }}</td><td class="r">{{ $amt($i->sgst_amount) }}</td><td class="r">{{ $amt($i->igst_amount) }}</td><td class="r">{{ $amt($i->total_amount) }}</td></tr>@endforeach
    <tr><td colspan="3" class="b">Total adjustment</td><td class="r b">{{ $amt($cn->taxable_amount) }}</td><td class="r b">{{ $amt($cn->cgst_amount) }}</td><td class="r b">{{ $amt($cn->sgst_amount) }}</td><td class="r b">{{ $amt($cn->igst_amount) }}</td><td class="r b">{{ $amt($cn->total_amount) }}</td></tr>
</tbody></table>
<div class="box mt"><span class="b">Amount in words:</span> {{ $words }}</div>
<p class="r mt">For {{ $s['legal_name'] }}<br><br><br>{{ $s['authorized_signatory'] ?? 'Authorised Signatory' }}</p>
</body></html>
