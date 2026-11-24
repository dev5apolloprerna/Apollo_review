@extends('layouts.reseller')
@section('title', 'Payout Details')
@section('content')
<form method="POST" action="{{ route('reseller.payout-profile.update') }}" class="card max-w-xl space-y-4" autocomplete="off">@csrf @method('PUT')
    <h1 class="h1">Payout bank details</h1>
    <p class="muted">Stored encrypted. Any change needs fresh verification by Apollo before your next payout.</p>
    @if ($profile)<p class="text-sm">Current: {{ $profile->bank_name }} ••••{{ substr((string) $profile->account_number, -4) }} · {{ $profile->verified ? 'Verified' : 'Pending verification' }}</p>@endif
    <div><label class="label">Account holder name</label><input name="account_holder" required class="input" value="{{ old('account_holder') }}"></div>
    <div><label class="label">Bank name</label><input name="bank_name" required class="input" value="{{ old('bank_name') }}"></div>
    <div><label class="label">Account number</label><input name="account_number" required inputmode="numeric" class="input"></div>
    <div><label class="label">IFSC</label><input name="ifsc" required maxlength="11" class="input uppercase" value="{{ old('ifsc') }}"></div>
    <div><label class="label">UPI ID (optional)</label><input name="upi_id" class="input" value="{{ old('upi_id') }}"></div>
    <button class="btn bg-emerald-700 text-white">Save</button>
</form>
@endsection
