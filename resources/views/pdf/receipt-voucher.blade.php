<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Receipt Voucher {{ $voucher->number }}</title>@include('pdf.styles')</head>
<body>
@php $c = \App\Models\CompanyTaxProfile::latest('effective_from')->first(); $r = $voucher->recipient_snapshot; @endphp
<h1>Receipt Voucher</h1>
<p class="muted">Advance received against future supplies of Apollo Review products (closed-loop reseller purchasing balance). Not a tax invoice; tax treatment of advances as approved by Apollo's CA.</p>
<table class="grid mt">
    <tr><th>Voucher No</th><td>{{ $voucher->number }}</td><th>Date</th><td>{{ $voucher->issued_at->format('d-m-Y') }}</td></tr>
    <tr><th>Received by</th><td colspan="3">{{ $c?->legal_name }} · GSTIN {{ $c?->gstin ?: 'Not configured' }} · {{ $c?->address }}</td></tr>
    <tr><th>Received from</th><td colspan="3">{{ $r['legal_name'] ?? '' }} · GSTIN {{ $r['gstin'] ?: 'Unregistered' }} · {{ $r['address'] ?? '' }}, {{ $r['city'] ?? '' }} ({{ $r['state_code'] ?? '' }})</td></tr>
    <tr><th>Amount</th><td class="b">INR {{ \App\Support\Money::format($voucher->amount, false) }}</td><th>Payment ref</th><td>{{ $voucher->payment->gateway_payment_id }}</td></tr>
    <tr><th>In words</th><td colspan="3">{{ $words }}</td></tr>
</table>
<p class="r mt">For {{ $c?->legal_name }}<br><br><br>Authorised Signatory</p>
</body></html>
