@extends('layouts.reseller')
@section('title', $title)
@section('content')
<h1 class="h1 mb-4">{{ $title }}</h1>
@include('shared.table', ['rows' => $items, 'columns' => [
    'Date' => fn ($i) => $i->order->paid_at?->format('d M Y'), 'Order' => fn ($i) => $i->order->number, 'Customer' => fn ($i) => $i->order->businessAccount?->name,
    'Item' => fn ($i) => \Illuminate\Support\Str::limit($i->description, 50), 'Qty' => fn ($i) => $i->quantity,
    'Taxable' => fn ($i) => inr($i->taxable_amount), 'Total' => fn ($i) => inr($i->total_amount), 'Channel' => fn ($i) => label($i->order->channel), 'Status' => fn ($i) => badge($i->order->status),
]])
@endsection
