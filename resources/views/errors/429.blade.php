@extends('layouts.base', ['noindex' => true])
@section('title', 'Too many attempts')
@section('body')
<div class="flex min-h-full items-center justify-center p-6">
    <div class="card max-w-md text-center">
        <div class="text-4xl">⏳</div>
        <h1 class="h1 mt-3">Too many attempts</h1>
        <p class="muted mt-2">For security, we limit how often this form can be submitted. Please wait
            @php $retry = (int) ($exception->getHeaders()['Retry-After'] ?? 60); @endphp
            {{ $retry >= 120 ? ceil($retry / 60).' minutes' : $retry.' seconds' }} and try again.</p>
        <div class="mt-6 flex justify-center gap-2">
            <a href="{{ url()->previous() }}" class="btn-secondary">Go back</a>
            <a href="{{ route('login') }}" class="btn-primary">Log in</a>
        </div>
    </div>
</div>
@endsection
