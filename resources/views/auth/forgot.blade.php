@extends('layouts.auth', [
    'tone' => strtolower($portal) === 'business'
        ? 'customer'
        : strtolower($portal)
])

@section('title', 'Forgot Password')

@section('content')

@if (in_array(strtolower($portal), ['business', 'customer']))

    {{-- FORGOT PASSWORD HEADER --}}

    <div class="mr-form-label">

        <span aria-hidden="true">&#10022;</span>

        Account Recovery

    </div>

    <h1 class="mr-form-title">

        Forgot your <em>password?</em>

    </h1>

    <p class="mr-form-description">

        Don't worry, it happens. Enter the email address associated
        with your business account and we'll send you a link
        to reset your password.

    </p>

    {{-- PASSWORD RESET FORM --}}

    <form method="POST"
          action="{{ $action }}"
          class="mr-form">

        @csrf

        {{-- EMAIL ADDRESS --}}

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

                <p class="mr-field-error">
                    {{ $message }}
                </p>

            @enderror

        </div>

        {{-- SEND RESET LINK BUTTON --}}

        <button type="submit" class="mr-submit">

            <span>Send reset link</span>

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

    {{-- EMAIL INFORMATION --}}

    <div class="mt-5 rounded-xl border border-[#C58C91]/30 bg-white/30 p-4">

        <div class="flex items-start gap-3">

            <svg width="20"
                 height="20"
                 class="shrink-0 text-[#682D43]"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <circle cx="12" cy="12" r="9"/>

                <path d="M12 11v5"/>

                <path d="M12 7h.01"/>

            </svg>

            <div>

                <p class="text-sm font-semibold text-[#682D43]">

                    Check your inbox

                </p>

                <p class="mt-1 text-xs leading-relaxed text-[#80666F]">

                    If you don't receive the reset email, please
                    check your spam or junk folder.

                </p>

            </div>

        </div>

    </div>

    <div class="mr-divider"></div>

    {{-- BACK TO LOGIN --}}

    <div class="mr-partner-link">

        <a href="{{ route('login') }}"
           class="mr-text-link inline-flex items-center gap-2">

            <svg width="16"
                 height="16"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.8"
                 stroke-linecap="round"
                 stroke-linejoin="round"
                 aria-hidden="true">

                <path d="m12 19-7-7 7-7"/>

                <path d="M5 12h14"/>

            </svg>

            Back to sign in

        </a>

    </div>

@else

    {{-- EXISTING ADMIN AND RESELLER FORGOT PASSWORD --}}

    <h1 class="h1">
        Reset your {{ $portal }} password
    </h1>

    <p class="muted mt-1">
        Enter your email and we'll send a reset link.
    </p>

    <form method="POST"
          action="{{ $action }}"
          class="mt-6 space-y-4">

        @csrf

        <div>

            <label class="label" for="email">
                Email
            </label>

            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                class="input"
            >

        </div>

        <button type="submit" class="btn-primary w-full">
            Send reset link
        </button>

    </form>

@endif

@endsection