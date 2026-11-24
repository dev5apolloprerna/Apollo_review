<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Payout statement</title>@include('pdf.styles')</head>
<body>
@php $amt = fn ($v) => 'INR '.\App\Support\Money::format((int) $v, false); @endphp
<h1>Payout Statement #{{ $payout->id }}</h1>
<p>{{ $payout->reseller->company_name }} ({{ $payout->reseller->code }}) · requested {{ $payout->created_at->format('d M Y') }} · status {{ label($payout->status) }}</p>
<p class="muted">This payout statement is not a GST tax invoice.</p>
<table class="grid mt" style="width:50%">
    <tr><td>Gross commission</td><td class="r">{{ $amt($payout->gross_amount) }}</td></tr>
    <tr><td>Add: GST on commission (if applicable)</td><td class="r">{{ $amt($payout->gst_amount) }}</td></tr>
    <tr><td>Less: TDS withheld</td><td class="r">{{ $amt($payout->tds_amount) }}</td></tr>
    <tr><td class="b">Net payout</td><td class="r b">{{ $amt($payout->net_amount) }}</td></tr>
    <tr><td>Payment reference</td><td>{{ $payout->payment_reference ?? '—' }} {{ $payout->paid_at ? '· '.$payout->paid_at->format('d M Y') : '' }}</td></tr>
</table>
<table class="grid mt"><thead><tr><th>Date</th><th>Order</th><th>Type</th><th class="r">Amount</th></tr></thead><tbody>
    @foreach ($payout->commissions as $c)<tr><td>{{ $c->created_at->format('d-m-Y') }}</td><td>{{ $c->order?->number }}</td><td>{{ $c->entry_type }}</td><td class="r">{{ $amt($c->amount) }}</td></tr>@endforeach
</tbody></table>
</body></html>
