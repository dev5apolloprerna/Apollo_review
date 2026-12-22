@extends('layouts.public')
@section('title', 'Contact Us')
@section('content')
<section class="mx-auto grid max-w-5xl gap-10 px-4 py-16 md:grid-cols-2">
    <div>
        <h1 class="text-4xl font-extrabold">Contact us</h1>
        @if (! empty($content['body_html']))<div class="prose mt-4">{!! $content['body_html'] !!}</div>@endif
        <dl class="mt-6 space-y-2 text-sm">
            <div><dt class="font-semibold">Company</dt><dd>{{ $site['company'] ?? 'Apollo Infotech' }}, {{ $site['address'] ?? 'Gujarat, India' }}</dd></div>
            @if (! empty($site['support_email']) && $site['support_email'] !== 'support@example.com')<div><dt class="font-semibold">Email</dt><dd>{{ $site['support_email'] }}</dd></div>@endif
            @if (! empty($site['support_phone']))<div><dt class="font-semibold">Phone</dt><dd>{{ $site['support_phone'] }}</dd></div>@endif
        </dl>
    </div>
    <form method="POST" action="{{ route('contact.submit') }}" class="card space-y-4">@csrf
        @include('layouts.partials.flash')
        <div><label class="label">Name</label><input name="name" required class="input" value="{{ old('name') }}"></div>
        <div><label class="label">Email</label><input name="email" type="email" required class="input" value="{{ old('email') }}"></div>
        <div><label class="label">Mobile</label><input name="mobile" class="input" value="{{ old('mobile') }}"></div>
        <div><label class="label">Subject</label><input name="subject" class="input" value="{{ old('subject') }}"></div>
        <div><label class="label">Message</label><textarea name="message" rows="5" required class="input">{{ old('message') }}</textarea></div>
        <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">
        <button class="btn-primary w-full">Send message</button>
    </form>
</section>
@endsection
