@extends('layouts.auth')
@section('title', 'Choose a new password')
@section('content')
<h1 class="h1">Choose a new password</h1>
<form method="POST" action="{{ $action }}" class="mt-6 space-y-4">@csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email', $email) }}" required class="input"></div>
    <div><label class="label">New password</label><input name="password" type="password" required class="input" autocomplete="new-password"></div>
    <div><label class="label">Confirm password</label><input name="password_confirmation" type="password" required class="input" autocomplete="new-password"></div>
    <button class="btn-primary w-full">Reset password</button>
</form>
@endsection
