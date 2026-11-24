@extends('layouts.auth', ['tone' => 'customer'])
@section('title', 'Start Free Trial')
@section('tagline', 'Start free — no credit card required.')
@section('content')
<h1 class="h1">Create your business account</h1>
<p class="muted mt-1">Free trial: {{ setting('trial.days', 14) }} days or {{ setting('trial.ai_generations', 5) }} AI review drafts, whichever comes first. No card needed.</p>
<form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">@csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Full name</label><input name="name" value="{{ old('name') }}" required class="input" autocomplete="name"></div>
        <div><label class="label">Business name</label><input name="business_name" value="{{ old('business_name') }}" required class="input" autocomplete="organization"></div>
    </div>
    <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="input" autocomplete="email"></div>
    <div><label class="label">Mobile number</label><input name="mobile" inputmode="numeric" maxlength="10" value="{{ old('mobile') }}" required class="input" placeholder="10-digit mobile"></div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Password</label><input name="password" type="password" required class="input" autocomplete="new-password"><p class="help">Min 10 characters with letters & numbers.</p></div>
        <div><label class="label">Confirm password</label><input name="password_confirmation" type="password" required class="input" autocomplete="new-password"></div>
    </div>
    <div><label class="label">Partner referral code (optional)</label><input name="referral_code" value="{{ old('referral_code', $ref) }}" class="input uppercase" maxlength="20"></div>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_terms" value="1" required class="mt-1 rounded"> <span>I accept the <a class="underline" target="_blank" href="{{ route('policy', 'terms-and-conditions') }}">Terms and Conditions</a> and <a class="underline" target="_blank" href="{{ route('policy', 'acceptable-use-policy') }}">Acceptable Use Policy</a>.</span></label>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_privacy" value="1" required class="mt-1 rounded"> <span>I have read the <a class="underline" target="_blank" href="{{ route('policy', 'privacy-policy') }}">Privacy Policy</a>.</span></label>
    <button class="btn-primary w-full">Create account</button>
</form>
<p class="mt-4 text-center text-sm">Already have an account? <a href="{{ route('login') }}" class="font-semibold text-brand-700">Sign in</a></p>
@endsection
