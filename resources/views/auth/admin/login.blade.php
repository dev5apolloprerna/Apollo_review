@extends('layouts.auth', ['tone' => 'admin'])
@section('title', 'Admin Login')
@section('tagline', 'Restricted administrative access. All activity is logged.')
@section('content')
<h1 class="h1">Administrator sign in</h1>
<form method="POST" action="{{ route('admin.login') }}" class="mt-6 space-y-4" autocomplete="off">@csrf
    <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required autofocus class="input"></div>
    <div><label class="label">Password</label><input name="password" type="password" required class="input" autocomplete="current-password"></div>
    <button class="btn w-full bg-slate-900 text-white hover:bg-black">Continue</button>
</form>
<p class="mt-4 text-center text-sm"><a href="{{ route('admin.password.request') }}" class="text-slate-500 underline">Forgot password?</a></p>
@endsection
