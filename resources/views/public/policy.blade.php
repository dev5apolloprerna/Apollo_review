@extends('layouts.public')
@section('title', $policy->seo_title ?: $policy->title)
@section('description', $policy->meta_description ?: $policy->title.' — Apollo Review')
@push('head_scripts')
<style>
    .legal-wrap { background: #F8F3EE; padding: 48px 16px 64px; }
    .legal { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #EADDD7; border-radius: 14px; padding: 36px 44px; color: #2B2025; font: 400 16px/1.7 'Hanken Grotesk', system-ui, sans-serif; overflow-wrap: anywhere; }
    .legal h1 { font: 500 34px/1.2 'Fraunces', Georgia, serif; color: #4A1D2F; margin: 0 0 6px; }
    .legal h2 { font: 700 20px/1.35 'Hanken Grotesk', system-ui, sans-serif; color: #4A1D2F; margin: 32px 0 8px; }
    .legal h3 { font: 700 16px/1.4 'Hanken Grotesk', system-ui, sans-serif; color: #4A1D2F; margin: 20px 0 6px; }
    .legal p { margin: 0 0 14px; }
    .legal ul, .legal ol { margin: 0 0 14px; padding-left: 22px; }
    .legal ul { list-style: disc; } .legal ol { list-style: decimal; }
    .legal li { margin: 5px 0; }
    .legal table { width: 100%; border-collapse: collapse; margin: 8px 0 18px; font-size: 15px; }
    .legal th, .legal td { border: 1px solid #EADDD7 !important; padding: 8px 12px !important; text-align: left; vertical-align: top; }
    .legal th { background: #F8F3EE !important; color: #4A1D2F; }
    .legal a { color: #7E3A55; text-decoration: underline; text-underline-offset: 2px; }
    .legal strong, .legal b { font-weight: 700; }
    .legal code { background: #F3E8DC; padding: 1px 5px; border-radius: 4px; font-size: 14px; }
    .legal blockquote { margin: 0 0 14px; padding: 12px 16px; background: #F8EFEA; border-left: 4px solid #C58C91; border-radius: 6px; }
    .legal blockquote p { margin: 0; }
    .legal-meta { color: #78636B; font-size: 14px; margin-bottom: 24px; }
    @media (max-width: 600px) { .legal-wrap { padding: 0; } .legal { border: 0; border-radius: 0; padding: 22px 18px; } .legal h1 { font-size: 28px; } }
</style>
@endpush
@section('content')
<div class="legal-wrap">
    <article class="legal">
        <h1>{{ $policy->title }}</h1>
        <div class="legal-meta">Version {{ $policy->currentVersion->version }} · Effective {{ $policy->currentVersion->effective_date->format('d M Y') }} · Last updated {{ $policy->currentVersion->created_at->format('d M Y') }}</div>
        {{-- {{placeholders}} (company, email, trial days …) are filled from the current settings. --}}
        {!! \App\Support\PolicyContent::render($policy->currentVersion->content) !!}
    </article>
</div>
@endsection
