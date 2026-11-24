@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="mb-4 flex flex-wrap items-end justify-between gap-3">
    <h1 class="h1">Platform overview</h1>
    <form class="flex gap-2"><input type="date" name="from" value="{{ $from->toDateString() }}" class="input w-auto"><input type="date" name="to" value="{{ $to->toDateString() }}" class="input w-auto"><button class="btn-secondary">Apply</button></form>
</div>
@php
$groups = [
    'Customers' => ['Registrations (period)' => $m['registrations'], 'Total accounts' => $m['total_accounts'], 'Active trials' => $m['active_trials'], 'Expired trials' => $m['expired_trials'],
        'Trial conversion' => $m['trial_conversion'].'%', 'Paying customers' => $m['paying_customers'], 'Active subscriptions' => $m['active_subscriptions'], 'Expired subscriptions' => $m['expired_subscriptions'],
        'Renewals due (30d)' => $m['upcoming_renewals'], 'Complimentary grants (period)' => $m['complimentary']],
    'Revenue (period)' => ['MRR equivalent' => inr($m['mrr']), 'ARR equivalent' => inr($m['arr']), 'Collections' => inr($m['collections']), 'Output GST' => inr($m['output_gst']),
        'Gateway deductions' => inr($m['gateway_deductions']), 'Refunds' => inr($m['refunds']), 'AI expense (est.)' => '₹'.number_format($m['ai_expense'], 2), 'Acrylic stand sales' => inr($m['stand_sales'])],
    'Resellers' => ['Resellers' => $m['resellers'], 'Active resellers' => $m['active_resellers'], 'Pending applications' => $m['pending_applications'], 'Reseller-generated sales' => inr($m['reseller_sales']),
        'Commissions (period)' => inr($m['reseller_commissions']), 'Pending payouts' => inr($m['pending_payouts'])],
    'Operations' => ['Active QR campaigns' => $m['active_campaigns'], 'QR scans' => $m['scans'], 'AI review requests' => $m['ai_requests'], 'Pending physical orders' => $m['pending_physical'],
        'Payment failures' => $m['payment_failures'], 'Settlement discrepancies' => $m['settlement_discrepancies']],
];
@endphp
@foreach ($groups as $g => $items)
    <h2 class="h2 mb-3 mt-6">{{ $g }}</h2>
    <div class="grid grid-cols-2 gap-4 md:grid-cols-5">@foreach ($items as $l => $v)@include('shared.stat', ['label' => $l, 'value' => $v])@endforeach</div>
@endforeach
<p class="mt-6 text-xs text-slate-500">MRR/ARR are equivalents derived from GST-inclusive prices of active paid terms. Collections are cash received; see Finance for taxable sales, deferred revenue and estimated surplus (not audited profit).</p>
@endsection
