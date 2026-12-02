@extends('layouts.auth', ['tone' => 'customer'])
@section('title', 'Set your password')
@section('content')
<h1 class="h1">Welcome, {{ $user->name }}</h1>
<p class="muted mt-1">You signed in with the temporary password created by your partner for <strong>{{ $user->businessAccount?->name }}</strong>. Please choose your own password. Your partner will not see it.</p>
@if ($errors->any())
    <div class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">
        @foreach ($errors->all() as $e)
            <div>{{ $e }}</div>
        @endforeach
    </div>
@endif
<form method="POST" action="{{ route('password.first.update') }}" class="mt-6 space-y-4">@csrf @method('PUT')
    <div><label class="label">Email</label><input value="{{ $user->email }}" disabled class="input bg-slate-50"></div>
    <div><label class="label">New password</label><input name="password" type="password" required minlength="10" class="input" autocomplete="new-password">
        <p class="help">At least 10 characters, with letters and numbers.</p></div>
    <div><label class="label">Confirm new password</label><input name="password_confirmation" type="password" required class="input" autocomplete="new-password"></div>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_terms" value="1" required class="mt-1 rounded"> <span>I accept the <a class="underline" target="_blank" href="{{ route('policy', 'terms-and-conditions') }}">Terms and Conditions</a>.</span></label>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="accept_privacy" value="1" required class="mt-1 rounded"> <span>I have read the <a class="underline" target="_blank" href="{{ route('policy', 'privacy-policy') }}">Privacy Policy</a>.</span></label>
    <button class="btn-primary w-full">Save password & continue</button>
</form>
<form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">@csrf<button class="text-sm text-slate-500 underline">Sign out</button></form>
@endsection
