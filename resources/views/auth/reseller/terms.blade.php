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
    {{ $updated ? 'Our terms have changed. Please read and accept them again to continue.' : 'Before you open the partner portal, please read and accept the documents below.' }}
</p>

<form method="POST" action="{{ route('reseller.terms.accept') }}" class="mr-form">
    @csrf

    @php
        [$privacy, $agreements] = $policies->partition(fn ($p) => $p->slug === 'privacy-policy');
        $ticks = array_filter([
            'accept_terms' => ['I accept the', $agreements->values()],
            'accept_privacy' => ['I have read the', $privacy->values()],
        ], fn ($tick, $name) => $name === 'accept_terms' || $tick[1]->isNotEmpty(), ARRAY_FILTER_USE_BOTH);
    @endphp
    <div class="space-y-3 rounded-xl border border-[#C58C91]/30 p-3" style="background: rgba(255, 255, 255, .06)">
        @foreach ($ticks as $name => [$text, $documents])
            <div>
                <label class="flex cursor-pointer items-start gap-3 text-sm leading-relaxed" style="color: #FFFDFC">
                    <input type="checkbox" name="{{ $name }}" value="1" required @checked(old($name))>
                    <span>
                        {{ $text }}
                        @forelse ($documents as $p)
                            <a href="{{ route('policy', $p->slug) }}" target="_blank" rel="noopener noreferrer" class="mr-text-link" style="text-decoration: underline; text-underline-offset: 3px">{{ $p->title }}</a>{{ in_array($p->id, $updated, true) ? ' (updated)' : '' }}{{ $loop->last ? '.' : ($loop->remaining === 1 ? ' and' : ',') }}
                        @empty
                            Terms and Conditions.
                        @endforelse
                    </span>
                </label>
                @error($name)<p class="mr-field-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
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
