@extends('layouts.auth', ['tone' => 'admin'])
@section('title', 'Admin Login')
@section('tagline', 'Restricted administrative access. All activity is logged.')
@section('content')
<div class="mr-form-label"><span aria-hidden="true">&#10022;</span> Administration</div>
<h1 class="mr-form-title">Admin <em>portal.</em></h1>
<p class="mr-form-description">Sign in to manage the My Reviews platform.</p>
<form method="POST" action="{{ route('admin.login') }}" class="mr-form" autocomplete="off">
    @csrf
    <div class="mr-field">
        <label for="email">Email address</label>
        <div class="mr-input-wrap">
            <svg class="mr-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m3 7 9 6 9-6"/></svg>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="mr-input @error('email') is-invalid @enderror" placeholder="Enter your email">
        </div>
        @error('email')<p class="mr-field-error">{{ $message }}</p>@enderror
    </div>
    <div class="mr-field">
        <label for="password">Password</label>
        <div class="mr-input-wrap">
            <svg class="mr-input-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V7a4 4 0 0 1 8 0v4M12 15v2"/></svg>
            <input id="password" name="password" type="password" required class="mr-input @error('password') is-invalid @enderror" autocomplete="current-password" placeholder="Enter your password">
        </div>
        @error('password')<p class="mr-field-error">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="mr-submit">Continue <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></button>
</form>
<p class="mr-register-text"><a href="{{ route('admin.password.request') }}" class="mr-text-link">Forgot password?</a></p>
@endsection