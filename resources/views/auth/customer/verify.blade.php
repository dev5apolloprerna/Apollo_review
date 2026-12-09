@extends('layouts.auth', ['tone' => 'customer'])

@section('title', 'Verify your email')

@section('content')

{{-- EMAIL VERIFICATION ICON --}}

<div class="mb-6 flex h-20 w-20 items-center justify-center rounded-2xl border border-[#C58C91]/40 bg-[#C58C91]/15">

    <svg width="38"
         height="38"
         viewBox="0 0 24 24"
         fill="none"
         stroke="#682D43"
         stroke-width="1.5"
         stroke-linecap="round"
         stroke-linejoin="round"
         aria-hidden="true">

        <rect x="2" y="4" width="20" height="15" rx="3"/>

        <path d="m2 7 10 6 10-6"/>

        <circle cx="19" cy="18" r="5" fill="#682D43" stroke="#F3E8DC"/>

        <path d="m17 18 1.5 1.5 2.5-3"
              stroke="#F3E8DC"/>

    </svg>

</div>

{{-- VERIFICATION HEADER --}}

<div class="mr-form-label">

    <span aria-hidden="true">&#10022;</span>

    One step closer

</div>

<h1 class="mr-form-title">

    Verify your <em>email.</em>

</h1>

<p class="mr-form-description">

    You're almost ready to get started! Please verify your
    email address to continue setting up your business account.

</p>

{{-- REGISTERED EMAIL ADDRESS --}}

<div class="mb-6 rounded-xl border border-[#C58C91]/40 bg-white/40 p-4">

    <div class="flex items-center gap-3">

        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#682D43] text-[#F3E8DC]">

            <svg width="20"
                 height="20"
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

        </div>

        <div class="min-w-0">

            <p class="text-xs text-[#80666F]">

                Verification link sent to

            </p>

            <p class="mt-1 break-all text-sm font-bold text-[#682D43]">

                {{ auth('web')->user()->email }}

            </p>

        </div>

    </div>

</div>

{{-- VERIFICATION INSTRUCTIONS --}}

<div class="mb-6 space-y-3">

    <div class="flex items-start gap-3">

        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#682D43]/10 text-xs font-bold text-[#682D43]">
            1
        </span>

        <p class="text-sm leading-relaxed text-[#80666F]">

            Open your registered email inbox.

        </p>

    </div>

    <div class="flex items-start gap-3">

        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#682D43]/10 text-xs font-bold text-[#682D43]">
            2
        </span>

        <p class="text-sm leading-relaxed text-[#80666F]">

            Click the verification link in the email from My Reviews.

        </p>

    </div>

    <div class="flex items-start gap-3">

        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#682D43]/10 text-xs font-bold text-[#682D43]">
            3
        </span>

        <p class="text-sm leading-relaxed text-[#80666F]">

            Continue setting up your business account.

        </p>

    </div>

</div>

{{-- RESEND VERIFICATION EMAIL --}}

<form method="POST"
      action="{{ route('verification.send') }}"
      class="mr-form">

    @csrf

    <button type="submit" class="mr-submit">

        <svg viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.7"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">

            <rect x="3" y="5" width="18" height="14" rx="3"/>

            <path d="m3 7 9 6 9-6"/>

        </svg>

        <span>Resend verification email</span>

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

{{-- EMAIL HELP --}}

<p class="mr-register-text">

    Didn't receive the email? Check your spam or junk folder.

</p>

<div class="mr-divider"></div>

{{-- LOGOUT --}}

<form method="POST"
      action="{{ route('logout') }}"
      class="flex justify-center">

    @csrf

    <button type="submit"
            class="mr-text-link inline-flex items-center gap-2 text-sm">

        <svg width="17"
             height="17"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.7"
             stroke-linecap="round"
             stroke-linejoin="round"
             aria-hidden="true">

            <path d="M10 17l5-5-5-5"/>

            <path d="M15 12H3"/>

            <path d="M12 3h7a2 2 0 0 1 2 2v14
                     a2 2 0 0 1-2 2h-7"/>

        </svg>

        Log out

    </button>

</form>

@endsection