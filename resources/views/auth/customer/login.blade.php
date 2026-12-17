{{-- Customer login.blade.php --}}

@extends('layouts.auth', ['tone' => 'customer'])

@section('title', 'Business Login')

@section('content')

<div class="mr-form-label">

    <span aria-hidden="true">&#10022;</span>

    Business Portal

</div>


<h1 class="mr-form-title">

    Welcome <em>back.</em>

</h1>


<p class="mr-form-description">

    Sign in to your business account and turn customer
    feedback into meaningful growth.

</p>


@if (setting('google.customer_access', false))

{{-- CONTINUE WITH GOOGLE: signs in, or creates the account on the first visit, and connects the Business Profile --}}

@include('auth.partials.google-button', [
    'postUrl' => route('google.popup'),
    'fallbackUrl' => route('google.login'),
    'label' => 'Continue with Google',
])


<p class="mr-google-note">

    New here? Continue with Google — your account is created instantly and your
    Google Business Profile reviews are connected. No signup form.

</p>


<div class="mr-or"><span>or sign in with email</span></div>

@endif


<form method="POST"
      action="{{ route('login') }}"
      class="mr-form">

    @csrf


    {{-- EMAIL ADDRESS --}}

    <div class="mr-field">

        <label for="email">

            Email address

        </label>


        <div class="mr-input-wrap">

            <svg
                class="mr-input-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true">

                <rect x="3"
                      y="5"
                      width="18"
                      height="14"
                      rx="3"/>

                <path d="m3 7 9 6 9-6"/>

            </svg>


            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                placeholder="you@business.com"
                required
                autocomplete="username"
                class="mr-input @error('email') is-invalid @enderror"
                @error('email')
                    aria-invalid="true"
                    aria-describedby="email-error"
                @enderror
            >

        </div>


        @error('email')

            <p class="mr-field-error" id="email-error">

                {{ $message }}

            </p>

        @enderror

    </div>


    {{-- PASSWORD --}}

    <div class="mr-field">

        <label for="password">

            Password

        </label>


        <div class="mr-input-wrap">

            <svg
                class="mr-input-icon"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true">

                <rect x="4"
                      y="11"
                      width="16"
                      height="10"
                      rx="3"/>

                <path d="M8 11V7a4 4 0 0 1 8 0v4"/>

                <path d="M12 15v2"/>

            </svg>


            <input
                id="password"
                name="password"
                type="password"
                placeholder="Enter your password"
                required
                autocomplete="current-password"
                class="mr-input @error('password') is-invalid @enderror"
                @error('password')
                    aria-invalid="true"
                    aria-describedby="password-error"
                @enderror
            >


            <button
                type="button"
                class="mr-password-toggle"
                id="togglePassword"
                aria-label="Show password"
                aria-controls="password"
                aria-pressed="false">


                {{-- SHOW PASSWORD ICON --}}

                <svg
                    id="eyeOpen"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true">

                    <path d="M2 12s3.6-7 10-7 10 7 10 7
                    -3.6 7-10 7-10-7-10-7z"/>

                    <circle cx="12" cy="12" r="3"/>

                </svg>


                {{-- HIDE PASSWORD ICON --}}

                <svg
                    id="eyeClosed"
                    style="display:none;"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true">

                    <path d="m3 3 18 18"/>

                    <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>

                    <path d="M9.9 5.2A10.9 10.9 0 0 1 12 5
                    c6.4 0 10 7 10 7a18 18 0 0 1-3 3.8"/>

                    <path d="M6.6 6.6A19 19 0 0 0 2 12s3.6 7
                    10 7a10 10 0 0 0 4.3-1"/>

                </svg>

            </button>

        </div>


        @error('password')

            <p class="mr-field-error" id="password-error">

                {{ $message }}

            </p>

        @enderror

    </div>


    {{-- REMEMBER ME AND FORGOT PASSWORD --}}

    <div class="mr-form-options">

        <label class="mr-remember">

            <input
                type="checkbox"
                name="remember"
                value="1"
                {{ old('remember') ? 'checked' : '' }}
            >

            <span>Remember me</span>

        </label>


        <a href="{{ route('password.request') }}"
           class="mr-text-link">

            Forgot password?

        </a>

    </div>


    {{-- SIGN IN BUTTON --}}

    <button type="submit" class="mr-submit">

        <span>

            Sign in to your account

        </span>


        <svg
            viewBox="0 0 24 24"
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


@unless (setting('google.customer_access', false))

<p class="mr-register-text">

    New here?

    <a href="{{ route('register') }}" class="mr-text-link">Create your account</a>

</p>

<p class="mr-google-note">

    Used Google to sign in before? Click “Forgot password?” to set a password for the same email.

</p>

@endunless


<div class="mr-divider"></div>


{{-- RESELLER LOGIN --}}

<div class="mr-partner-link">

    <span>

        Are you a partner?

    </span>


    <a href="{{ route('reseller.login') }}"
       class="mr-text-link">

        Reseller login &#8599;

    </a>

</div>

@endsection


@push('styles')

<style>
    .mr-google-note { margin:.6rem 0 0; font-size:.82rem; color:#64748b; text-align:center; }
    .mr-or { display:flex; align-items:center; gap:.75rem; margin:1.25rem 0; color:#94a3b8; font-size:.8rem; }
    .mr-or::before, .mr-or::after { content:""; flex:1; height:1px; background:#e2e8f0; }
</style>

@endpush


@push('scripts')

<script>

    document.addEventListener('DOMContentLoaded', function () {

        const password = document.getElementById('password');

        const toggle = document.getElementById('togglePassword');

        const eyeOpen = document.getElementById('eyeOpen');

        const eyeClosed = document.getElementById('eyeClosed');


        if (!password || !toggle || !eyeOpen || !eyeClosed) {

            return;

        }


        toggle.addEventListener('click', function () {

            const isHidden = password.type === 'password';


            password.type = isHidden ? 'text' : 'password';


            eyeOpen.style.display = isHidden ? 'none' : 'block';

            eyeClosed.style.display = isHidden ? 'block' : 'none';


            toggle.setAttribute(
                'aria-label',
                isHidden ? 'Hide password' : 'Show password'
            );


            toggle.setAttribute(
                'aria-pressed',
                isHidden ? 'true' : 'false'
            );

        });

    });

</script>

@endpush