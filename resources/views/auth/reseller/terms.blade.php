@extends('layouts.auth', ['tone' => 'reseller'])

@section('title', 'Accept Terms & Conditions')

@section('content')

<div class="mr-form-label">
    <span aria-hidden="true">&#10022;</span>
    {{ $updated ? 'Updated terms' : 'One last thing' }}
</div>

<h1 class="mr-form-title">
    Accept our <em>terms.</em>
</h1>

<p class="mr-form-description">
    {{ $updated ? 'Our terms have changed. Please read and accept them again to continue.' : 'Before you open the partner portal, please read and accept the terms below.' }}
</p>

<form method="POST" action="{{ route('reseller.terms.accept') }}" class="mr-form">
    @csrf

    <div class="space-y-6 overflow-y-auto rounded-xl border border-[#C58C91]/30 bg-white p-4 text-left text-sm leading-relaxed text-[#4A1D2F]" style="max-height: 45vh" tabindex="0" role="region" aria-label="Terms and Conditions">
        @foreach ($policies as $p)
            <section>
                <h2 class="text-base font-bold">{{ $p->title }} @if (in_array($p->id, $updated, true))<span class="badge-amber">Updated</span>@endif</h2>
                <p class="text-xs text-slate-500">Version {{ $p->currentVersion->version }} · Effective {{ $p->currentVersion->effective_date->format('d M Y') }}</p>
                <div class="prose prose-sm mt-2 max-w-none break-words">{!! $p->currentVersion->content !!}</div>
            </section>
        @endforeach
    </div>

    <div>
        <label class="flex cursor-pointer items-start gap-3 text-sm leading-relaxed" style="color: #FFFDFC">
            <input type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))>
            <span>I have read and accept {{ $policies->pluck('title')->join(', ', ' and ') ?: 'the Terms and Conditions' }}.</span>
        </label>
        @error('accept_terms')<p class="mr-field-error">{{ $message }}</p>@enderror
    </div>

    <p class="text-xs leading-relaxed" style="color: #F3E8DC">
        For your protection we record the date and time of your acceptance, your IP address ({{ request()->ip() }}) and your browser.
    </p>

    <button type="submit" class="mr-submit">
        <span>Accept &amp; continue</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
        </svg>
    </button>
</form>

<div class="mr-divider"></div>

<form method="POST" action="{{ route('reseller.logout') }}" class="flex justify-center">
    @csrf
    <button type="submit" class="mr-text-link inline-flex items-center gap-2 text-sm">Log out</button>
</form>

@endsection
