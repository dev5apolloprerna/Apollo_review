@extends('layouts.auth', ['tone' => 'customer'])

@section('title', 'Accept Terms & Conditions')

@section('content')

<div class="mr-form-label">
    <span aria-hidden="true">&#10022;</span>
    One last thing
</div>

<h1 class="mr-form-title">
    Accept our <em>terms.</em>
</h1>

<p class="mr-form-description">
    Before you continue with {{ \App\Support\Brand::NAME }}, please read and accept our
    Terms &amp; Conditions and Privacy Policy.
</p>

<form method="POST" action="{{ route('terms.accept') }}" class="mr-form">
    @csrf

    <div class="space-y-3 rounded-xl border border-[#C58C91]/30 bg-white/30 p-3">
        <div>
            <label class="flex cursor-pointer items-start gap-3 text-xs leading-relaxed text-[#4A1D2F]">
                <input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))>
                <span>
                    I accept the
                    <a href="{{ route('policy', 'terms-and-conditions') }}" target="_blank" rel="noopener noreferrer" class="mr-text-link underline">Terms and Conditions</a>
                    and
                    <a href="{{ route('policy', 'acceptable-use-policy') }}" target="_blank" rel="noopener noreferrer" class="mr-text-link underline">Acceptable Use Policy</a>.
                </span>
            </label>
            @error('accept_terms')<p class="mr-field-error">{{ $message }}</p>@enderror
        </div>

        <div>
            <label class="flex cursor-pointer items-start gap-3 text-xs leading-relaxed text-[#4A1D2F]">
                <input type="checkbox" name="accept_privacy" value="1" required @checked(old('accept_privacy'))>
                <span>
                    I have read the
                    <a href="{{ route('policy', 'privacy-policy') }}" target="_blank" rel="noopener noreferrer" class="mr-text-link underline">Privacy Policy</a>.
                </span>
            </label>
            @error('accept_privacy')<p class="mr-field-error">{{ $message }}</p>@enderror
        </div>
    </div>

    <p class="text-xs leading-relaxed text-[#80666F]">
        For your protection we record the date and time of your acceptance and your IP address
        ({{ request()->ip() }}).
    </p>

    <button type="submit" class="mr-submit">
        <span>Accept &amp; continue</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
        </svg>
    </button>
</form>

<div class="mr-divider"></div>

<form method="POST" action="{{ route('logout') }}" class="flex justify-center">
    @csrf
    <button type="submit" class="mr-text-link inline-flex items-center gap-2 text-sm">Log out</button>
</form>

@endsection
