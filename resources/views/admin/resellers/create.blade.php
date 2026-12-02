@extends('layouts.admin')
@section('title', 'Add reseller')
@section('content')
<div class="mb-4 flex items-center justify-between">
    <h1 class="h1">Add reseller</h1>
    <a href="{{ route('admin.resellers.index') }}" class="btn-secondary">Back to resellers</a>
</div>
<p class="muted mb-6">Resellers can only be created here. On save the account is active immediately, a reseller code is issued, and the login ID (email) with a temporary password is emailed to the reseller. They must set their own password on first login.</p>

<form method="POST" action="{{ route('admin.resellers.store') }}" class="space-y-6" x-data="{ gst: {{ old('gst_registered') ? 'true' : 'false' }} }">@csrf
    <div class="card space-y-4">
        <h2 class="h2">Reseller details</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Contact person</label><input name="contact_name" value="{{ old('contact_name') }}" required class="input"></div>
            <div><label class="label">Company name</label><input name="company_name" value="{{ old('company_name') }}" required class="input"></div>
            <div><label class="label">Business type</label>
                <select name="business_type" class="input" required>@foreach (['Digital marketing agency', 'IT company', 'Freelancer', 'Consultant', 'Other'] as $t)<option @selected(old('business_type') === $t)>{{ $t }}</option>@endforeach</select></div>
            <div><label class="label">Website</label><input name="website" type="url" value="{{ old('website') }}" class="input"></div>
            <div><label class="label">Email (login ID)</label><input name="email" type="email" value="{{ old('email') }}" required class="input">@error('email')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="label">Mobile</label><input name="mobile" value="{{ old('mobile') }}" required maxlength="13" class="input">@error('mobile')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
        </div>
        <div><label class="label">Business address</label><input name="address" value="{{ old('address') }}" required class="input"></div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label class="label">City</label><input name="city" value="{{ old('city') }}" required class="input"></div>
            <div><label class="label">State</label><select name="state_code" class="input" required>@foreach ($states as $c => $s)<option value="{{ $c }}" @selected(old('state_code', '24') == $c)>{{ $s }}</option>@endforeach</select></div>
            <div><label class="label">PIN code</label><input name="pin_code" value="{{ old('pin_code') }}" required maxlength="6" class="input"></div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="gst_registered" value="0"><input type="checkbox" name="gst_registered" value="1" x-model="gst" class="rounded"> GST registered</label>
        <div class="grid gap-4 sm:grid-cols-3">
            <div x-show="gst" x-cloak><label class="label">GSTIN</label><input name="gstin" value="{{ old('gstin') }}" maxlength="15" class="input uppercase">@error('gstin')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="label">PAN</label><input name="pan" value="{{ old('pan') }}" maxlength="10" class="input uppercase"></div>
            <div><label class="label">Expected customers / month</label><select name="expected_volume" class="input">@foreach (['1–5', '6–20', '21–50', '50+'] as $v)<option @selected(old('expected_volume') === $v)>{{ $v }}</option>@endforeach</select></div>
        </div>
    </div>

    <div class="card space-y-3">
        <h2 class="h2">Commercial terms</h2>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="commission_enabled" value="0"><input type="checkbox" name="commission_enabled" value="1" @checked(old('commission_enabled', true))> Earns commission on customer payments</label>
        <label class="flex items-center gap-2 text-sm"><input type="hidden" name="renewal_commission_enabled" value="0"><input type="checkbox" name="renewal_commission_enabled" value="1" @checked(old('renewal_commission_enabled', true))> Earns commission when their customers renew</label>
        <div class="max-w-sm"><label class="label">Wholesale pricing profile (optional, for wallet model)</label><select name="reseller_pricing_profile_id" class="input"><option value="">None</option>@foreach ($profiles as $p)<option value="{{ $p->id }}" @selected(old('reseller_pricing_profile_id') == $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <p class="help">The prepaid wallet model can be enabled later from the reseller's page (needs legal approval confirmation).</p>
    </div>

    <div class="card">
        <h2 class="h2 mb-2">Product-wise discount agreed with the reseller</h2>
        @include('admin.resellers._discounts')
    </div>

    <button class="btn-primary">Create reseller &amp; email login</button>
</form>
@endsection
