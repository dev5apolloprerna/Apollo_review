@extends('layouts.reseller')
@section('title', 'Orders')
@section('content')
<h1 class="h1 mb-4">Orders</h1>
@include('shared.table', ['rows' => $orders, 'columns' => [
    'Order' => fn ($o) => $o->number, 'Date' => fn ($o) => $o->created_at->format('d M Y'), 'Customer' => fn ($o) => $o->businessAccount?->name ?? '—',
    'Channel' => fn ($o) => label($o->channel), 'Purchaser' => fn ($o) => $o->purchaser_type === 'reseller' ? 'You' : 'Customer',
    'Total' => fn ($o) => inr($o->total_amount), 'Status' => fn ($o) => badge($o->status),
    'Invoice' => fn ($o) => $o->invoice && $o->invoice->reseller_id === current_reseller()->id ? new \Illuminate\Support\HtmlString('<a class="text-emerald-700" href="'.route('reseller.documents.invoice', $o->invoice).'">'.e($o->invoice->number).'</a>') : '—',
]])
@endsection
