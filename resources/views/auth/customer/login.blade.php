@extends('layouts.auth', ['tone' => 'customer'])
@section('title', 'Business Login')
@section('content')
<h1 class="h1">Sign in to your business account</h1>
<p class="muted mt-1">New here? <a href="{{ route('register') }}" class="font-semibold text-brand-700">Start your free trial</a></p>
<form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">@csrf
    <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input"></div>
    <div><label class="label" for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password" class="input"></div>
    <div class="flex items-center justify-between text-sm">
        <label class="flex items-center gap-2"><input type="checkbox" name="remember" class="rounded"> Remember me</label>
        <a href="{{ route('password.request') }}" class="text-brand-700">Forgot password?</a>
    </div>
    <button class="btn-primary w-full">Sign in</button>
</form>
<p class="mt-6 text-center text-xs text-slate-500">Are you a partner? <a href="{{ route('reseller.login') }}" class="underline">Reseller login</a></p>
@endsection
