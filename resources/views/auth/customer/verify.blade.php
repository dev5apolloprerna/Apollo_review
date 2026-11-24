@extends('layouts.auth', ['tone' => 'customer'])
@section('title', 'Verify your email')
@section('content')
<h1 class="h1">Verify your email</h1>
<p class="muted mt-2">We sent a verification link to <strong>{{ auth('web')->user()->email }}</strong>. Click it to continue setting up your business.</p>
<form method="POST" action="{{ route('verification.send') }}" class="mt-6">@csrf<button class="btn-secondary">Resend verification email</button></form>
<form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="text-sm text-slate-500 underline">Log out</button></form>
@endsection
