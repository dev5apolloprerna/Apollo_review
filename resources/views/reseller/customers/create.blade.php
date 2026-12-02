@extends('layouts.reseller')
@section('title', 'Add Customer')
@section('content')
<form method="POST" action="{{ route('reseller.customers.store') }}" class="card max-w-xl space-y-4">@csrf
    <h1 class="h1">Add a customer</h1>
    <p class="muted">A secure password is <strong>generated automatically</strong>. It is emailed to the customer and shown to you once (copy or share on WhatsApp). The customer must set their own password the first time they sign in. The customer is linked to you, and their payments and renewals appear in your portal.</p>
    <div><label class="label">Business name</label><input name="business_name" required class="input" value="{{ old('business_name') }}"></div>
    <div><label class="label">Owner name</label><input name="owner_name" required class="input" value="{{ old('owner_name') }}"></div>
    <div><label class="label">Email (login ID)</label><input type="email" name="email" required class="input" value="{{ old('email') }}">@error('email')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">Mobile</label><input name="mobile" required maxlength="13" class="input" value="{{ old('mobile') }}" placeholder="10-digit mobile">
        <p class="help">Each mobile number can be registered only once in Apollo Review. Used for the WhatsApp share.</p>
        @error('mobile')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <button class="btn bg-emerald-700 text-white">Create customer & generate password</button>
</form>
@endsection
