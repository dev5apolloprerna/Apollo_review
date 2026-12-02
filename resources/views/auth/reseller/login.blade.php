@extends('layouts.auth', ['tone' => 'reseller'])
@section('title', 'Partner Login')
@section('tagline', 'Grow your business with the Apollo Review Partner Program.')
@section('content')
<h1 class="h1">Partner portal sign in</h1>
<p class="muted mt-1">Use the login ID and password emailed to you by Apollo Review. Want to become a partner? <a href="{{ route('contact') }}" class="font-semibold text-emerald-700">Contact us</a></p>
<form method="POST" action="{{ route('reseller.login') }}" class="mt-6 space-y-4">@csrf
    <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required autofocus class="input" autocomplete="username"></div>
    <div><label class="label">Password</label><input name="password" type="password" required class="input" autocomplete="current-password"></div>
    <div class="flex items-center justify-between text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" name="remember" class="rounded"> Remember me</label>
        <a href="{{ route('reseller.password.request') }}" class="text-emerald-700">Forgot password?</a>
    </div>
    <button class="btn w-full bg-emerald-700 text-white hover:bg-emerald-800">Sign in</button>
</form>
@endsection
