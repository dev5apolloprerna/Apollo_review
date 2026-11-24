@extends('layouts.admin')
@section('title', 'Payout requests')
@section('content')
<div class="mb-4 flex items-center justify-between"><h1 class="h1">Payout requests</h1>
    <form><select name="status" onchange="this.form.submit()" class="input w-auto"><option value="">Any status</option>@foreach (['requested', 'under_review', 'approved', 'processing', 'paid', 'failed', 'rejected', 'cancelled'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ label($s) }}</option>@endforeach</select></form></div>
@include('shared.table', ['rows' => $payouts, 'columns' => [
    'Requested' => fn ($p) => $p->created_at->format('d M Y'), 'Reseller' => fn ($p) => $p->reseller->company_name, 'Gross' => fn ($p) => inr($p->gross_amount),
    'GST' => fn ($p) => inr($p->gst_amount), 'TDS' => fn ($p) => inr($p->tds_amount), 'Net' => fn ($p) => inr($p->net_amount), 'Status' => fn ($p) => badge($p->status), 'UTR' => fn ($p) => $p->payment_reference ?? '—',
], 'link' => fn ($p) => route('admin.payouts.show', $p)])
@endsection
