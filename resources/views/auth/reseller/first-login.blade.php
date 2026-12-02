@extends('layouts.auth', ['tone' => 'reseller'])
@section('title', 'Set your password')
@section('tagline', 'Welcome to the Apollo Review Partner Program.')
@section('content')
<h1 class="h1">Set your own password</h1>
<p class="muted mt-1">You signed in with the temporary password from your welcome email. Choose a new password to continue.</p>
<form method="POST" action="{{ route('reseller.first-login.update') }}" class="mt-6 space-y-4">@csrf @method('PUT')
    <div><label class="label">Temporary password (from the email)</label><input name="current_password" type="password" required class="input" autocomplete="current-password">@error('current_password')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">New password</label><input name="password" type="password" required class="input" autocomplete="new-password">@error('password')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
    <div><label class="label">Confirm new password</label><input name="password_confirmation" type="password" required class="input" autocomplete="new-password"></div>
    <p class="help">At least 10 characters with letters and numbers.</p>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_agreement" value="1" required class="mt-1 rounded"> <span>I accept the <a class="underline" target="_blank" href="{{ route('policy', 'reseller-agreement') }}">Reseller Agreement</a> and <a class="underline" target="_blank" href="{{ route('policy', 'reseller-terms-and-conditions') }}">Reseller Terms</a>.</span></label>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_privacy" value="1" required class="mt-1 rounded"> <span>I have read the <a class="underline" target="_blank" href="{{ route('policy', 'privacy-policy') }}">Privacy Policy</a>.</span></label>
    <button class="btn w-full bg-emerald-700 text-white hover:bg-emerald-800">Save and continue</button>
</form>
<form method="POST" action="{{ route('reseller.logout') }}" class="mt-4 text-center">@csrf<button class="text-sm text-slate-500 underline">Sign out</button></form>
@endsection
