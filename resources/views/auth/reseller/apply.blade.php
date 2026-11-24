@extends('layouts.auth', ['tone' => 'reseller'])
@section('title', 'Apply as a Partner')
@section('tagline', 'Promote Apollo Review, onboard businesses and earn eligible commissions.')
@section('content')
<h1 class="h1">Partner application</h1>
<p class="muted mt-1">Applications are reviewed by our team. Income is not guaranteed and depends on your own sales.</p>
<form method="POST" action="{{ route('reseller.apply') }}" class="mt-6 space-y-4" x-data="{ gst: {{ old('gst_registered') ? 'true' : 'false' }} }">@csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Full name</label><input name="contact_name" value="{{ old('contact_name') }}" required class="input"></div>
        <div><label class="label">Company name</label><input name="company_name" value="{{ old('company_name') }}" required class="input"></div>
        <div><label class="label">Business type</label>
            <select name="business_type" class="input" required>@foreach (['Digital marketing agency', 'IT company', 'Freelancer', 'Consultant', 'Other'] as $t)<option @selected(old('business_type') === $t)>{{ $t }}</option>@endforeach</select></div>
        <div><label class="label">Website</label><input name="website" type="url" value="{{ old('website') }}" class="input"></div>
        <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="input"></div>
        <div><label class="label">Mobile</label><input name="mobile" value="{{ old('mobile') }}" required maxlength="10" class="input"></div>
    </div>
    <div><label class="label">Business address</label><input name="address" value="{{ old('address') }}" required class="input"></div>
    <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="label">City</label><input name="city" value="{{ old('city') }}" required class="input"></div>
        <div><label class="label">State</label><select name="state_code" class="input" required>@foreach ($states as $c => $s)<option value="{{ $c }}" @selected(old('state_code', '24') == $c)>{{ $s }}</option>@endforeach</select></div>
        <div><label class="label">PIN code</label><input name="pin_code" value="{{ old('pin_code') }}" required maxlength="6" class="input"></div>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="gst_registered" value="0"><input type="checkbox" name="gst_registered" value="1" x-model="gst" class="rounded"> GST registered</label>
    <div class="grid gap-4 sm:grid-cols-2">
        <div x-show="gst" x-cloak><label class="label">GSTIN</label><input name="gstin" value="{{ old('gstin') }}" maxlength="15" class="input uppercase"></div>
        <div><label class="label">PAN (for tax compliance)</label><input name="pan" value="{{ old('pan') }}" maxlength="10" class="input uppercase"></div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Expected customers / month</label><select name="expected_volume" class="input">@foreach (['1–5', '6–20', '21–50', '50+'] as $v)<option>{{ $v }}</option>@endforeach</select></div>
    </div>
    <div><label class="label">Why do you want to join?</label><textarea name="reason_for_joining" rows="3" class="input">{{ old('reason_for_joining') }}</textarea></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Password</label><input name="password" type="password" required class="input" autocomplete="new-password"></div>
        <div><label class="label">Confirm password</label><input name="password_confirmation" type="password" required class="input" autocomplete="new-password"></div>
    </div>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_agreement" value="1" required class="mt-1 rounded"> <span>I accept the <a class="underline" target="_blank" href="{{ route('policy', 'reseller-agreement') }}">Reseller Agreement</a> and <a class="underline" target="_blank" href="{{ route('policy', 'reseller-terms-and-conditions') }}">Reseller Terms</a>.</span></label>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_privacy" value="1" required class="mt-1 rounded"> <span>I have read the <a class="underline" target="_blank" href="{{ route('policy', 'privacy-policy') }}">Privacy Policy</a>.</span></label>
    <button class="btn w-full bg-emerald-700 text-white hover:bg-emerald-800">Submit application</button>
</form>
@endsection
