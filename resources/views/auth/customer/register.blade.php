@extends('layouts.auth', ['tone' => 'customer'])

@section('title', 'Start Free Trial')

@section('tagline', 'Start free - no credit card required.')

@section('content')

{{-- REGISTRATION HEADER --}}

<div class="mr-form-label">
    <span aria-hidden="true">&#10022;</span>
    Start your journey
</div>

<h1 class="mr-form-title">
    Let's grow <em>together.</em>
</h1>

<p class="mr-form-description">
    Create your business account and turn genuine customer
    feedback into meaningful growth.
</p>

{{-- FREE TRIAL INFORMATION --}}

<div class="mb-5 rounded-xl border border-[#C58C91]/40 bg-white/40 p-3">

    <div class="flex items-center gap-3">

        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#682D43] text-[#F3E8DC]">

            <svg width="21" height="21"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.6"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <rect x="3" y="8" width="18" height="4" rx="1"/>
                <path d="M5 12v9h14v-9M12 8v13"/>
                <path d="M12 8H7.5A2.5 2.5 0 1 1 10 5.5L12 8z"/>
                <path d="M12 8h4.5A2.5 2.5 0 1 0 14 5.5L12 8z"/>

            </svg>

        </div>

        <div>

            <p class="text-sm font-bold text-[#682D43]">
                Start your free trial
            </p>

            <p class="mt-1 text-xs leading-relaxed text-[#80666F]">
                {{ setting('trial.days', 7) }} days or
                {{ setting('trial.ai_generations', 5) }} AI review drafts,
                whichever comes first. No card needed.
            </p>

        </div>

    </div>

</div>

{{-- REGISTRATION FORM --}}

<form method="POST"
      action="{{ route('register') }}"
      class="mr-form">

    @csrf

    {{-- FULL NAME & BUSINESS NAME --}}

    <div class="grid gap-4 sm:grid-cols-2">

        <div class="mr-field">

            <label for="name">
                Full name
            </label>

            <div class="mr-input-wrap">

                <svg class="mr-input-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <circle cx="12" cy="8" r="4"/>
                    <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>

                </svg>

                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    placeholder="Full name"
                    required
                    autocomplete="name"
                    class="mr-input @error('name') is-invalid @enderror"
                >

            </div>

            @error('name')
                <p class="mr-field-error">{{ $message }}</p>
            @enderror

        </div>

        <div class="mr-field">

            <label for="business_name">
                Business name
            </label>

            <div class="mr-input-wrap">

                <svg class="mr-input-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <rect x="4" y="3" width="16" height="18" rx="2"/>
                    <path d="M9 21v-4h6v4"/>
                    <path d="M8 7h2m4 0h2M8 11h2m4 0h2"/>

                </svg>

                <input
                    id="business_name"
                    name="business_name"
                    type="text"
                    value="{{ old('business_name') }}"
                    placeholder="Business name"
                    required
                    autocomplete="organization"
                    class="mr-input @error('business_name') is-invalid @enderror"
                >

            </div>

            @error('business_name')
                <p class="mr-field-error">{{ $message }}</p>
            @enderror

        </div>

    </div>

    {{-- MOBILE NUMBER & EMAIL ADDRESS --}}

    <div class="grid gap-4 sm:grid-cols-2">

        <div class="mr-field">

        <label for="mobile">
            Mobile number
        </label>

        {{-- Country code (India +91 by default) + mobile number. Stored as users.country_code + users.mobile. --}}
        <div style="display:flex;gap:8px">

            {{-- Compact "+91" button; the native dropdown on top of it opens the full list (country names). --}}
            <div class="mr-cc{{ $errors->has('country_code') ? ' is-invalid' : '' }}">
                <span class="mr-cc-label" aria-hidden="true">+{{ \App\Support\Mobile::code(old('country_code')) }}</span>
                <svg class="mr-cc-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                @include('shared.country-code-select', [
                    'selected' => old('country_code'), 'id' => 'country_code', 'label' => 'Country code', 'class' => 'mr-cc-native',
                    'onchange' => "this.parentNode.querySelector('.mr-cc-label').textContent = '+' + this.value",
                ])
            </div>

            <div class="mr-input-wrap" style="flex:1;min-width:0">

                <svg class="mr-input-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <rect x="7" y="2" width="10" height="20" rx="2"/>
                    <path d="M11 18h2"/>

                </svg>

                <input
                    id="mobile"
                    name="mobile"
                    type="tel"
                    inputmode="numeric"
                    maxlength="16"
                    pattern="[0-9]{10}"
                    title="Enter a 10-digit mobile number"
                    {{-- Digits only, 10 at most: a pasted "+91 98765 43210" or "098765 43210" becomes 9876543210. --}}
                    oninput="var d = this.value.replace(/\D/g, ''), cc = (document.getElementById('country_code') || {}).value || '91'; if (d.length > 10 && d.indexOf(cc) === 0) d = d.slice(cc.length); if (d.length > 10 && d[0] === '0') d = d.replace(/^0+/, ''); this.value = d.slice(0, 10)"
                    value="{{ old('mobile') }}"
                    placeholder="10-digit number"
                    required
                    autocomplete="tel-national"
                    class="mr-input @error('mobile') is-invalid @enderror"
                >

            </div>

        </div>

        <style>
            .mr-cc { position: relative; flex: 0 0 84px; height: 50px; display: flex; align-items: center; gap: 4px; padding: 0 10px 0 14px; background: #FFFDFC; border: 1px solid #E5D2CF; border-radius: 10px; font-size: 14px; font-weight: 600; color: #4A1D2F; }
            .mr-cc.is-invalid { border-color: #B91C1C; }
            .mr-cc:focus-within { border-color: #682D43; box-shadow: 0 0 0 3px #682D431A; }
            .mr-cc-label { flex: 1; }
            .mr-cc-caret { width: 14px; height: 14px; color: #947F85; }
            .mr-cc-native { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; font-size: 14px; }
        </style>

        @error('country_code')
            <p class="mr-field-error">{{ $message }}</p>
        @enderror

        @error('mobile')
            <p class="mr-field-error">{{ $message }}</p>
        @enderror

    </div>

        <div class="mr-field">

        <label for="email">
            Email address
        </label>

        <div class="mr-input-wrap">

            <svg class="mr-input-icon"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <rect x="3" y="5" width="18" height="14" rx="3"/>
                <path d="m3 7 9 6 9-6"/>

            </svg>

            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                placeholder="you@business.com"
                required
                autocomplete="email"
                class="mr-input @error('email') is-invalid @enderror"
            >

        </div>

        @error('email')
            <p class="mr-field-error">{{ $message }}</p>
        @enderror

    </div>

    </div>

    {{-- GST NUMBER & CITY (optional for the free trial) --}}

    <div class="grid gap-4 sm:grid-cols-2">

        <div class="mr-field" data-gst-field>
            <label for="gstin">GST number <span style="font-weight:400;opacity:.7">(optional)</span></label>
            <div class="mr-input-wrap"><svg class="mr-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/></svg>
                <input id="gstin" name="gstin" type="text" value="{{ old('gstin') }}" placeholder="15-character GSTIN" maxlength="15" autocomplete="off" oninput="this.value = this.value.toUpperCase()" class="mr-input @error('gstin') is-invalid @enderror">
            </div>
            @error('gstin')<p class="mr-field-error">{{ $message }}</p>@enderror
        </div>

        <div class="mr-field">
            <label for="city">City <span style="font-weight:400;opacity:.7">(optional)</span></label>
            <div class="mr-input-wrap"><svg class="mr-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <input id="city" name="city" type="text" value="{{ old('city') }}" placeholder="City" maxlength="100" autocomplete="address-level2" class="mr-input @error('city') is-invalid @enderror">
            </div>
            @error('city')<p class="mr-field-error">{{ $message }}</p>@enderror
        </div>

    </div>

    {{-- STATE & COUNTRY (optional for the free trial) --}}

    <div class="grid gap-4 sm:grid-cols-2">

        <div class="mr-field">
            <label for="state">State / region <span style="font-weight:400;opacity:.7">(optional)</span></label>
            <div class="mr-input-wrap" data-state-box><svg class="mr-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <select id="state" name="state" autocomplete="address-level1" class="mr-input @error('state') is-invalid @enderror" style="width:100%;height:52px;padding:0 14px 0 42px;background:#FFFDFC;border:1px solid #E5D2CF;border-radius:10px;font-size:14px">
                    <option value="">Select state</option>
                    @foreach ($states as $s)<option value="{{ $s }}" @selected(old('state') === $s)>{{ $s }}</option>@endforeach
                </select>
            </div>
            {{-- Outside India: the state is typed (shown instead of the list by shared/location-toggle). --}}
            <input id="state_text" name="state" type="text" value="{{ old('state') }}" placeholder="State / province / region" maxlength="100" disabled style="display:none !important" class="mr-input @error('state') is-invalid @enderror">
            @error('state')<p class="mr-field-error">{{ $message }}</p>@enderror
        </div>

        <div class="mr-field">
            <label for="country">Country <span style="font-weight:400;opacity:.7">(optional)</span></label>
            <div class="mr-input-wrap"><svg class="mr-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <input id="country" name="country" type="text" value="{{ old('country', 'India') }}" placeholder="Country" maxlength="80" autocomplete="country-name" class="mr-input @error('country') is-invalid @enderror">
            </div>
            @error('country')<p class="mr-field-error">{{ $message }}</p>@enderror
        </div>

    </div>

    {{-- PASSWORD & CONFIRM PASSWORD --}}

    <div class="grid gap-4 sm:grid-cols-2">

        {{-- PASSWORD --}}

        <div class="mr-field">

            <label for="password">
                Password
            </label>

            <div class="mr-input-wrap">

                <svg class="mr-input-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <rect x="4" y="11" width="16" height="10" rx="3"/>
                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    <path d="M12 15v2"/>

                </svg>

                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Password"
                    required
                    autocomplete="new-password"
                    aria-describedby="password-help"
                    class="mr-input @error('password') is-invalid @enderror"
                >

            </div>

            @error('password')
                <p class="mr-field-error">{{ $message }}</p>
            @enderror

        </div>

        {{-- CONFIRM PASSWORD --}}

        <div class="mr-field">

            <label for="password_confirmation">
                Confirm password
            </label>

            <div class="mr-input-wrap">

                <svg class="mr-input-icon"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.7"
                     stroke-linecap="round"
                     stroke-linejoin="round"
                     aria-hidden="true">

                    <rect x="4" y="11" width="16" height="10" rx="3"/>
                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    <path d="m9 16 2 2 4-4"/>

                </svg>

                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    placeholder="Confirm"
                    required
                    autocomplete="new-password"
                    class="mr-input @error('password_confirmation') is-invalid @enderror"
                >

            </div>

            @error('password_confirmation')
                <p class="mr-field-error">{{ $message }}</p>
            @enderror

        </div>

    </div>

    <p id="password-help"
       class="-mt-2 text-xs text-[#80666F]">

        Minimum 10 characters with letters &amp; numbers.

    </p>

    {{-- PARTNER REFERRAL CODE --}}

    <div class="mr-field">

        <label for="referral_code">
            Partner referral code
            <span class="font-normal text-[#80666F]">
                (optional)
            </span>
        </label>

        <div class="mr-input-wrap">

            <svg class="mr-input-icon"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="M20 13 11 22 2 13V2h11l7 7a3 3 0 0 1 0 4z"/>
                <circle cx="7" cy="7" r="1.5"/>

            </svg>

            <input
                id="referral_code"
                name="referral_code"
                type="text"
                value="{{ old('referral_code', $ref ?? '') }}"
                maxlength="20"
                placeholder="Enter referral code"
                class="mr-input uppercase @error('referral_code') is-invalid @enderror"
            >

        </div>

        @error('referral_code')
            <p class="mr-field-error">{{ $message }}</p>
        @enderror

    </div>

    {{-- TERMS AND PRIVACY POLICY --}}

    <div class="space-y-3 rounded-xl border border-[#C58C91]/30 bg-white/30 p-3">

        {{-- TERMS AND CONDITIONS --}}

        <div>

            <label class="flex cursor-pointer items-start gap-3 text-xs leading-relaxed text-[#4A1D2F]">

                <input
                    type="checkbox"
                    name="accept_terms"
                    value="1"
                    required
                    @checked(old('accept_terms'))
                >

                <span>

                    I accept the

                    <a href="{{ route('policy', 'terms-and-conditions') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="mr-text-link underline">
                        Terms and Conditions
                    </a>

                    and

                    <a href="{{ route('policy', 'acceptable-use-policy') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="mr-text-link underline">
                        Acceptable Use Policy
                    </a>.

                </span>

            </label>

            @error('accept_terms')
                <p class="mr-field-error">{{ $message }}</p>
            @enderror

        </div>

        {{-- PRIVACY POLICY --}}

        <div>

            <label class="flex cursor-pointer items-start gap-3 text-xs leading-relaxed text-[#4A1D2F]">

                <input
                    type="checkbox"
                    name="accept_privacy"
                    value="1"
                    required
                    @checked(old('accept_privacy'))
                >

                <span>

                    I have read the

                    <a href="{{ route('policy', 'privacy-policy') }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="mr-text-link underline">
                        Privacy Policy
                    </a>.

                </span>

            </label>

            @error('accept_privacy')
                <p class="mr-field-error">{{ $message }}</p>
            @enderror

        </div>

    </div>

    {{-- CREATE ACCOUNT BUTTON --}}

    <button type="submit" class="mr-submit">

        <span>Start my free trial</span>

        <svg viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.8"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">

            <path d="M5 12h14"/>
            <path d="m12 5 7 7-7 7"/>

        </svg>

    </button>

</form>

{{-- EXISTING ACCOUNT LOGIN --}}

<p class="mr-register-text">

    Already have an account?

    <a href="{{ route('login') }}" class="mr-text-link">
        Sign in
    </a>

</p>

@include('shared.location-toggle')
@endsection