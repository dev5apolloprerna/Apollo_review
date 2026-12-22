@extends('layouts.reseller')
@section('title', 'My Customers')
@section('content')
<div class="mb-4 flex flex-wrap justify-between gap-3"><h1 class="h1">My customers</h1>
    <div class="flex gap-2">
        <form class="flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Business, email or mobile" class="input"><button class="btn-secondary">Search</button></form>
        <a href="{{ route('reseller.customers.create') }}" class="btn bg-emerald-700 text-white">+ Add customer</a>
    </div>
</div>
@include('shared.table', ['rows' => $customers, 'columns' => [
    'Business' => fn ($a) => $a->name, 'Owner' => fn ($a) => $a->owner?->name, 'Mobile' => fn ($a) => $a->owner?->displayMobile(), 'Email' => fn ($a) => $a->owner?->email,
    'Status' => fn ($a) => badge($a->status), 'Access' => fn ($a) => $a->reseller_access_allowed ? 'Granted' : 'Revoked by customer',
], 'link' => fn ($a) => route('reseller.customers.show', $a->id), 'empty' => 'No customers yet — share your referral link or add a customer.'])
@endsection
