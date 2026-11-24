@extends('layouts.auth', ['tone' => strtolower($portal) === 'business' ? 'customer' : strtolower($portal)])
@section('title', 'Forgot password')
@section('content')
<h1 class="h1">Reset your {{ $portal }} password</h1>
<p class="muted mt-1">Enter your email and we'll send a reset link.</p>
<form method="POST" action="{{ $action }}" class="mt-6 space-y-4">@csrf
    <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email') }}" required class="input"></div>
    <button class="btn-primary w-full">Send reset link</button>
</form>
@endsection
