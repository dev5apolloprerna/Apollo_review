@extends('layouts.reseller')
@section('title', 'My Customers')
@section('content')
<div class="mb-4 flex justify-between"><h1 class="h1">My customers</h1><form class="flex gap-2"><input name="q" value="{{ request('q') }}" placeholder="Search" class="input"><button class="btn-secondary">Search</button></form></div>
@include('shared.table', ['rows' => $customers, 'columns' => [
    'Business' => fn ($a) => $a->name, 'Owner' => fn ($a) => $a->owner?->name, 'Email' => fn ($a) => $a->owner?->email,
    'Status' => fn ($a) => badge($a->status), 'Access' => fn ($a) => $a->reseller_access_allowed ? 'Granted' : 'Revoked by customer',
], 'link' => fn ($a) => route('reseller.customers.show', $a->id), 'empty' => 'No customers yet — share your referral link or add a customer.'])
@endsection
