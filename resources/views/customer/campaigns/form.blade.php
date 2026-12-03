@extends('layouts.app')
@section('title', $campaign->exists ? 'Edit campaign' : 'New campaign')
@section('content')
<form method="POST" action="{{ $campaign->exists ? route('campaigns.update', $campaign) : route('campaigns.store') }}" class="card max-w-3xl space-y-4">@csrf @if ($campaign->exists) @method('PUT') @endif
    <h1 class="h1">{{ $campaign->exists ? 'Edit '.$campaign->name : 'New QR campaign' }}</h1>
    @unless ($campaign->exists)
        <div x-data="{ pid: @js((string) old('business_profile_id', $profiles->first()?->id)), defaults: @js($defaults ?? (object) []) }">
            <label class="label">Business profile</label>
            <select name="business_profile_id" class="input" required x-model="pid">@foreach ($profiles as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
            {{-- Question template that will be applied automatically, based on the chosen business's category / services --}}
            <p class="help mt-1" x-show="defaults[pid]" x-cloak>Questions start from the default template “<span x-text="defaults[pid]?.name"></span>” (<span x-text="defaults[pid]?.scope"></span>). You can change them before publishing.</p>
            <p class="help mt-1" x-show="!defaults[pid]">No default question template for this business yet — next you can pick a template, generate questions with AI or write your own.</p>
        </div>
    @endunless
    <div><label class="label">Campaign name</label><input name="name" required class="input" value="{{ old('name', $campaign->name) }}" placeholder="e.g. Reception desk"></div>
    <div><label class="label">Welcome message</label><textarea name="welcome_message" rows="2" class="input">{{ old('welcome_message', $campaign->welcome_message) }}</textarea></div>
    <div><label class="label">Thank-you message</label><textarea name="thank_you_message" rows="2" class="input">{{ old('thank_you_message', $campaign->thank_you_message) }}</textarea></div>
    <div class="grid gap-4 sm:grid-cols-3">
        <div><label class="label">Brand colour</label><input type="color" name="brand_color" value="{{ old('brand_color', $campaign->brand_color) }}" class="h-10 w-20 rounded"></div>
        <div><label class="label">Review length</label><select name="ai_settings[review_length]" class="input">@foreach (['short', 'medium', 'long'] as $l)<option value="{{ $l }}" @selected(($campaign->ai_settings['review_length'] ?? 'medium') === $l)>{{ ucfirst($l) }}</option>@endforeach</select></div>
        <div><label class="label">Languages</label>@foreach (config('apollo.supported_languages') as $c => $n)<label class="mr-3 inline-flex items-center gap-1 text-sm"><input type="checkbox" name="languages[]" value="{{ $c }}" @checked(in_array($c, $campaign->languages ?? array_keys(config('apollo.supported_languages'))))> {{ $n }}</label>@endforeach</div>
    </div>
    <div><label class="label">Google review URL override (optional)</label><input name="google_review_url" class="input" value="{{ old('google_review_url', $campaign->google_review_url) }}"><p class="help">Leave blank to use the business profile's link.</p></div>
    @if ($campaign->exists && isset($items))
        <div><label class="label">Products & services shown</label>
            @foreach ($items as $i)<label class="mr-4 inline-flex items-center gap-1 text-sm"><input type="checkbox" name="items[]" value="{{ $i->id }}" @checked($campaign->productsServices->contains($i))> {{ $i->name }}</label>@endforeach</div>
    @endif
    <button class="btn-primary">Save</button>
</form>
@endsection
