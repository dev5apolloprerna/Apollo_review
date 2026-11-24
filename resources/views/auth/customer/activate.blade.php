@extends('layouts.auth', ['tone' => 'customer'])
@section('title', 'Activate your account')
@section('content')
<h1 class="h1">Welcome, {{ $user->name }}</h1>
<p class="muted mt-1">Set your own password for <strong>{{ $user->businessAccount->name }}</strong>. Your partner will never see it.</p>
<form method="POST" action="{{ route('activation.store', $token) }}" class="mt-6 space-y-4">@csrf
    <div><label class="label">Email</label><input value="{{ $user->email }}" disabled class="input bg-slate-50"></div>
    <div><label class="label">Password</label><input name="password" type="password" required class="input" autocomplete="new-password"></div>
    <div><label class="label">Confirm password</label><input name="password_confirmation" type="password" required class="input" autocomplete="new-password"></div>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_terms" value="1" required class="mt-1 rounded"> <span>I accept the <a class="underline" target="_blank" href="{{ route('policy', 'terms-and-conditions') }}">Terms and Conditions</a>.</span></label>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_privacy" value="1" required class="mt-1 rounded"> <span>I have read the <a class="underline" target="_blank" href="{{ route('policy', 'privacy-policy') }}">Privacy Policy</a>.</span></label>
    <button class="btn-primary w-full">Activate account</button>
</form>
@endsection
