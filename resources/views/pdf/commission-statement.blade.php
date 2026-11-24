<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Commission statement</title>@include('pdf.styles')</head>
<body>
@php $amt = fn ($v) => 'INR '.\App\Support\Money::format((int) $v, false); @endphp
<h1>Commission Statement</h1>
<p>{{ $reseller->company_name }} ({{ $reseller->code }}) · {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}</p>
<p class="muted">This statement is not a GST tax invoice. Commission is calculated on the GST-exclusive value of eligible, verified sales after discounts.</p>
<table class="grid mt"><thead><tr><th>Date</th><th>Customer</th><th>Order</th><th>Type</th><th class="r">Basis</th><th>Rule</th><th class="r">Amount</th><th>Status</th></tr></thead><tbody>
    @foreach ($entries as $e)<tr><td>{{ $e->created_at->format('d-m-Y') }}</td><td>{{ $e->businessAccount?->name }}</td><td>{{ $e->order?->number }}</td><td>{{ $e->entry_type }}</td><td class="r">{{ $amt($e->basis_amount) }}</td><td>{{ ($e->rule_snapshot['calc_type'] ?? '').' '.($e->rule_snapshot['value'] ?? '') }}</td><td class="r">{{ $amt($e->amount) }}</td><td>{{ $e->status }}</td></tr>@endforeach
    <tr><td colspan="6" class="b">Net</td><td class="r b">{{ $amt($entries->sum('amount')) }}</td><td></td></tr>
</tbody></table>
</body></html>
