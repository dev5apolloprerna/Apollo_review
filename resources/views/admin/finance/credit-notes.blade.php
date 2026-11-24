@extends('layouts.admin')
@section('title', 'Credit Notes')
@section('content')
<h1 class="h1 mb-4">Credit notes</h1>
@include('shared.table', ['rows' => $notes, 'columns' => [
    'Number' => fn ($c) => $c->number, 'Date' => fn ($c) => $c->issued_at->format('d M Y'), 'Invoice' => fn ($c) => $c->invoice->number, 'Reason' => fn ($c) => \Illuminate\Support\Str::limit($c->reason, 40),
    'Taxable' => fn ($c) => inr($c->taxable_amount), 'GST' => fn ($c) => inr($c->cgst_amount + $c->sgst_amount + $c->igst_amount), 'Total' => fn ($c) => inr($c->total_amount),
], 'link' => fn ($c) => route('admin.credit-notes.pdf', $c)])
@endsection
