@extends('layouts.reseller')
@section('title', 'Add Customer')
@section('content')
<form method="POST" action="{{ route('reseller.customers.store') }}" class="card max-w-xl space-y-4">@csrf
    <h1 class="h1">Add a customer</h1>
    <p class="muted">We'll email the customer a secure link to set their own password and accept the terms. You never see or set their password.</p>
    <div><label class="label">Business name</label><input name="business_name" required class="input" value="{{ old('business_name') }}"></div>
    <div><label class="label">Owner name</label><input name="owner_name" required class="input" value="{{ old('owner_name') }}"></div>
    <div><label class="label">Email</label><input type="email" name="email" required class="input" value="{{ old('email') }}"></div>
    <div><label class="label">Mobile</label><input name="mobile" required maxlength="10" class="input" value="{{ old('mobile') }}"></div>
    <button class="btn bg-emerald-700 text-white">Send invitation</button>
</form>
@endsection
