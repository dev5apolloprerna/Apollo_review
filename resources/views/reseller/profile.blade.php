@extends('layouts.reseller')
@section('title', 'Profile')
@section('content')
<div class="grid gap-6 lg:grid-cols-2">
    <form method="POST" action="{{ route('reseller.profile.update') }}" class="card space-y-3">@csrf @method('PUT')
        <h2 class="h2">Company profile</h2>
        <p class="text-sm">{{ $reseller->company_name }} · Code {{ $reseller->code }} · {{ badge($reseller->status) }}</p>
        <div><label class="label">Contact name</label><input name="contact_name" value="{{ $reseller->contact_name }}" class="input" required></div>
        <div><label class="label">Mobile</label><input name="mobile" value="{{ $reseller->mobile }}" class="input" required></div>
        <div><label class="label">Website</label><input name="website" value="{{ $reseller->website }}" class="input"></div>
        <div><label class="label">Address</label><input name="address" value="{{ $reseller->address }}" class="input" required></div>
        <div class="grid grid-cols-2 gap-3"><div><label class="label">City</label><input name="city" value="{{ $reseller->city }}" class="input" required></div><div><label class="label">PIN</label><input name="pin_code" value="{{ $reseller->pin_code }}" class="input" required></div></div>
        <button class="btn bg-emerald-700 text-white">Save</button>
    </form>
    <div class="space-y-6">
        <div class="card"><h2 class="h2">Billing details (for wholesale invoices)</h2>
            @include('customer.billing.profile-fields', ['profile' => $billing ?? new \App\Models\BillingProfile(['legal_name' => $reseller->company_name, 'gstin' => $reseller->gstin, 'is_registered' => $reseller->gst_registered, 'state_code' => $reseller->state_code, 'email' => $reseller->email, 'address' => $reseller->address, 'city' => $reseller->city, 'pin_code' => $reseller->pin_code]), 'action' => route('reseller.profile.billing'), 'method' => 'PUT', 'returnTo' => null])
        </div>
        <form method="POST" action="{{ route('reseller.profile.password') }}" class="card space-y-3">@csrf @method('PUT')
            <h2 class="h2">Change password</h2>
            <input type="password" name="current_password" placeholder="Current password" class="input" required>
            <input type="password" name="password" placeholder="New password" class="input" required>
            <input type="password" name="password_confirmation" placeholder="Confirm new password" class="input" required>
            <button class="btn-secondary">Update password</button>
        </form>
    </div>
</div>
@endsection
