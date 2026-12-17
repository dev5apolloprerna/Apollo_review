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

    @include('auth.customer._accept-terms')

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
