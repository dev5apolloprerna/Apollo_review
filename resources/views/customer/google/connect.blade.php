@extends('layouts.app')
@section('title', 'Connect Google account')
@section('content')
<div class="mx-auto max-w-lg">
    <div class="card space-y-4 p-6 text-center">
        <h1 class="h1">Connect a Google account</h1>
        <p class="muted">Choose the Google account that owns or manages your Business Profile. In the Google window, tick the
            permission to <strong>manage your Google business listings</strong>, so we can show your reviews and post your replies.</p>
        @include('auth.partials.google-button', [
            'postUrl' => route('google.connect.popup'),
            'fallbackUrl' => route('google.connect', ['redirect' => 1]),
            'label' => 'Connect with Google',
        ])
        <p class="text-xs text-slate-500">You can connect several Google accounts. Nothing is posted on Google unless you click “Post reply”.</p>
        <a href="{{ route('google.locations.index') }}" class="text-sm font-semibold text-slate-600 hover:underline">← Back to Google profiles</a>
    </div>
</div>
@endsection
