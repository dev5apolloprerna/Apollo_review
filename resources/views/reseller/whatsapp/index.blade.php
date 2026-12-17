@extends('layouts.reseller')
@section('title', 'WhatsApp Packages')
@section('content')
<h1 class="h1">WhatsApp packages for your customers</h1>
<p class="muted mb-4">Messages always belong to the customer you buy them for and cannot be moved to another customer.</p>
<form class="mb-4 flex max-w-md gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="Customer name"><button class="btn-secondary">Search</button></form>
@include('shared.table', ['rows' => $customers, 'columns' => [
    'Customer' => fn ($a) => $a->name, 'Owner' => fn ($a) => $a->owner?->name ?? '—', 'Purchased' => fn ($a) => number_format($a->whatsapp['purchased']),
    'Used' => fn ($a) => number_format($a->whatsapp['used']), 'Available' => fn ($a) => number_format($a->whatsapp['available']),
    '' => fn ($a) => new \Illuminate\Support\HtmlString('<a class="font-semibold text-emerald-700 underline" href="'.e(route('reseller.customers.whatsapp', $a->id)).'">Buy / view</a>'),
], 'empty' => 'No customers yet.'])
@endsection
