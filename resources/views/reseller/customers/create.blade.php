@extends('layouts.reseller')
@section('title', 'Add Customer')
@section('content')
{{-- Same details as the customer signup page (21 Dec 2026): name, business, country code + mobile, email, GST, city, state, country. --}}
<form method="POST" action="{{ route('reseller.customers.store') }}" class="card max-w-3xl space-y-4">@csrf
    <h1 class="h1">Add a customer</h1>
    <p class="muted">A secure password is <strong>generated automatically</strong>. It is emailed to the customer and shown to you once (copy or share on WhatsApp). The customer must set their own password the first time they sign in. The customer is linked to you, and their payments and renewals appear in your portal.</p>

    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label" for="owner_name">Owner name</label><input id="owner_name" name="owner_name" required class="input" value="{{ old('owner_name') }}" autocomplete="name">
            @error('owner_name')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="business_name">Business name</label><input id="business_name" name="business_name" required class="input" value="{{ old('business_name') }}" autocomplete="organization">
            @error('business_name')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>

        <div><label class="label" for="mobile">Mobile number</label>
            <div class="flex gap-2">
                @include('shared.country-code-select', ['selected' => old('country_code'), 'id' => 'country_code', 'class' => 'input w-36 shrink-0'])
                {{-- 10 digits, as on the signup page; a pasted "+91 98765 43210" or "098765 43210" becomes 9876543210. --}}
                <input id="mobile" name="mobile" type="tel" inputmode="numeric" required maxlength="16" pattern="[0-9]{10}" title="Enter a 10-digit mobile number" class="input min-w-0 flex-1"
                       value="{{ old('mobile') }}" placeholder="10-digit number"
                       oninput="var d = this.value.replace(/\D/g, ''), cc = (document.getElementById('country_code') || {}).value || '91'; if (d.length > 10 && d.indexOf(cc) === 0) d = d.slice(cc.length); if (d.length > 10 && d[0] === '0') d = d.replace(/^0+/, ''); this.value = d.slice(0, 10)">
            </div>
            @error('country_code')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            @error('mobile')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
            <p class="help">Each mobile number can be registered only once in Apollo Review. Used for the WhatsApp share.</p></div>
        <div><label class="label" for="email">Email (login ID)</label><input id="email" type="email" name="email" required class="input" value="{{ old('email') }}" autocomplete="email">
            @error('email')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>

        <div data-gst-field><label class="label" for="gstin">GST number <span class="font-normal text-slate-400">(optional)</span></label>
            <input id="gstin" name="gstin" class="input uppercase" maxlength="15" value="{{ old('gstin') }}" placeholder="24ABCDE1234F1Z5" autocomplete="off" oninput="this.value = this.value.toUpperCase().replace(/\s+/g, '')">
            @error('gstin')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="city">City <span class="font-normal text-slate-400">(optional)</span></label><input id="city" name="city" class="input" maxlength="100" value="{{ old('city') }}" autocomplete="address-level2">
            @error('city')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>

        <div><label class="label" for="state">State / region <span class="font-normal text-slate-400">(optional)</span></label>
            <select id="state" name="state" class="input">
                <option value="">Select state</option>
                @foreach ($states as $state)
                    <option value="{{ $state }}" @selected(old('state') === $state)>{{ $state }}</option>
                @endforeach
            </select>
            {{-- Outside India: the state is typed (shared/location-toggle shows it instead of the list). --}}
            <input id="state_text" name="state" class="input" maxlength="100" value="{{ old('state') }}" placeholder="State / province / region" disabled style="display:none !important">
            @error('state')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
        <div><label class="label" for="country">Country <span class="font-normal text-slate-400">(optional)</span></label><input id="country" name="country" class="input" maxlength="80" value="{{ old('country', 'India') }}" autocomplete="country-name">
            @error('country')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
    </div>
    <p class="help">GST, City, State and Country are saved on the customer's account (as at signup) and used for new business profiles and billing details. A GST number must match the state chosen. For a customer outside India, type the country: the State becomes a text box and no GST number is asked.</p>

    <button class="btn bg-emerald-700 text-white">Create customer & generate password</button>
</form>
@include('shared.location-toggle')
@endsection
