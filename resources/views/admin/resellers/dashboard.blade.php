@extends('layouts.admin')
@section('title', 'Reseller performance')
@section('content')
<h1 class="h1 mb-4">Reseller performance</h1>
@include('shared.table', ['rows' => $rows, 'columns' => [
    'Reseller' => fn ($r) => $r['reseller']->company_name.' ('.$r['reseller']->code.')', 'Customers' => fn ($r) => $r['customers'], 'Trials' => fn ($r) => $r['trials'],
    'Paid customers' => fn ($r) => $r['paid'], 'Sales (incl. GST)' => fn ($r) => inr($r['sales']), 'GST-excl. sales' => fn ($r) => inr($r['taxable']), 'Renewals' => fn ($r) => inr($r['renewals']),
    'Commission' => fn ($r) => inr($r['commission']), 'Est. contribution after commission' => fn ($r) => inr($r['profit_estimate']),
], 'link' => fn ($r) => route('admin.resellers.show', $r['reseller'])])
<p class="mt-3 text-xs text-slate-500">Profitability is an estimate before gateway, AI, support and fulfilment costs. Export detailed reports from Reports & Exports.</p>
@endsection
