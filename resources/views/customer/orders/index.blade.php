@extends('layouts.app')
@section('title', 'My Orders')
@section('content')
<h1 class="h1 mb-4">My orders</h1>
@include('shared.table', ['rows' => $orders, 'columns' => [
    'Order' => fn ($o) => $o->number, 'Date' => fn ($o) => $o->created_at->format('d M Y'), 'Items' => fn ($o) => $o->items->where('item_type', '!=', 'shipping')->pluck('description')->map(fn ($d) => \Illuminate\Support\Str::limit($d, 40))->implode('; '),
    'Total' => fn ($o) => inr($o->total_amount), 'Status' => fn ($o) => badge($o->status), 'Delivery' => fn ($o) => $o->physicalOrder ? label($o->physicalOrder->status) : '—',
], 'link' => fn ($o) => route('orders.show', $o)])
@endsection
