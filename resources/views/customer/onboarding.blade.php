@extends('layouts.base', ['noindex' => true])
@section('title', 'Set up your business')

@section('body')
@php $steps = [1 => 'Business information', 2 => 'Products & services', 3 => 'Google review link', 4 => 'Questions', 5 => 'Preview & activate']; @endphp
<div class="mx-auto max-w-3xl px-4 py-10">
    <div class="mb-8 flex items-center justify-between"><span class="text-lg font-bold text-brand-700">Apollo Review</span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-sm text-slate-500">Log out</button></form></div>
    <ol class="mb-8 grid grid-cols-5 gap-2 text-center text-xs">
        @foreach ($steps as $n => $label)
            <li><div class="mx-auto grid h-8 w-8 place-items-center rounded-full {{ $n < $step ? 'bg-emerald-500 text-white' : ($n === $step ? 'bg-brand-600 text-white' : 'bg-slate-200 text-slate-500') }}">{{ $n < $step ? '✓' : $n }}</div><div class="mt-1 hidden sm:block">{{ $label }}</div></li>
        @endforeach
    </ol>
    @include('layouts.partials.flash')
    <div class="card">
    @if ($step === 1)
        <h1 class="h1">Tell us about your business</h1>
        <form method="POST" action="{{ route('onboarding.store', 1) }}" enctype="multipart/form-data" class="mt-6 space-y-4" x-data="{ custom: {{ old('industry_id', $profile?->industry_id) ? 'false' : ($profile?->custom_industry ? 'true' : 'false') }} }">@csrf
            <div><label class="label">Business name</label><input name="name" required class="input" value="{{ old('name', $profile->name ?? $account->name) }}"></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label">Industry</label>
                    <select name="industry_id" class="input" @change="custom = $event.target.value === ''">
                        @foreach ($industries as $i)<option value="{{ $i->id }}" @selected(old('industry_id', $profile?->industry_id) == $i->id)>{{ $i->icon }} {{ $i->name }}</option>@endforeach
                        <option value="" @selected(! old('industry_id', $profile?->industry_id) && $profile?->custom_industry)>Other (type your own)</option>
                    </select></div>
                <div x-show="custom" x-cloak><label class="label">Your industry</label><input name="custom_industry" class="input" value="{{ old('custom_industry', $profile?->custom_industry) }}"></div>
                <div><label class="label">Business category</label><input name="category" class="input" value="{{ old('category', $profile?->category) }}" placeholder="e.g. Multi-speciality dental clinic"></div>
            </div>
            <div><label class="label">Description</label><textarea name="description" rows="3" class="input">{{ old('description', $profile?->description) }}</textarea></div>
            <div><label class="label">Logo</label><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="text-sm"></div>
            <div><label class="label">Address</label><input name="address" class="input" value="{{ old('address', $profile?->address) }}"></div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label class="label">City</label><input name="city" required class="input" value="{{ old('city', $profile?->city) }}"></div>
                <div><label class="label">State</label><select name="state" class="input">@foreach ($states as $s)<option @selected(old('state', $profile->state ?? 'Gujarat') === $s)>{{ $s }}</option>@endforeach</select></div>
                <div><label class="label">Country</label><input name="country" required class="input" value="{{ old('country', $profile->country ?? 'India') }}"></div>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label class="label">Website</label><input name="website" type="url" class="input" value="{{ old('website', $profile?->website) }}"></div>
                <div><label class="label">Contact number</label><input name="contact_number" class="input" value="{{ old('contact_number', $profile?->contact_number) }}"></div>
                <div><label class="label">Preferred language</label><select name="preferred_language" class="input">@foreach ($languages as $c => $n)<option value="{{ $c }}" @selected(old('preferred_language', $profile->preferred_language ?? 'en') === $c)>{{ $n }}</option>@endforeach</select></div>
            </div>
            <button class="btn-primary">Save & continue</button>
        </form>

    @elseif ($step === 2)
        <h1 class="h1">Products & services</h1>
        <p class="muted mt-1">Customers pick the one they experienced, so their review mentions what actually happened.</p>
        <form method="POST" action="{{ route('onboarding.store', 2) }}" class="mt-6" x-data="{ items: @js($profile->productsServices()->orderBy('sort_order')->get(['id', 'name', 'type'])) }">@csrf
            <template x-for="(it, i) in items" :key="i">
                <div class="mb-2 flex gap-2">
                    <input type="hidden" :name="`items[${i}][id]`" :value="it.id">
                    <input :name="`items[${i}][name]`" x-model="it.name" required class="input" placeholder="Name">
                    <select :name="`items[${i}][type]`" x-model="it.type" class="input w-36"><option value="service">Service</option><option value="product">Product</option></select>
                    <button type="button" @click="i > 0 && ([items[i-1], items[i]] = [items[i], items[i-1]])" class="btn-secondary btn-sm" aria-label="Move up">↑</button>
                    <button type="button" @click="items.splice(i, 1)" class="btn-secondary btn-sm" aria-label="Remove">✕</button>
                </div>
            </template>
            <button type="button" @click="items.push({ id: null, name: '', type: 'service' })" class="btn-secondary btn-sm mt-2">+ Add</button>
            <div class="mt-6 flex gap-2"><a href="{{ route('onboarding.show', 1) }}" class="btn-secondary">Back</a><button class="btn-primary">Save & continue</button></div>
        </form>

    @elseif ($step === 3)
        <h1 class="h1">Your Google review link</h1>
        <p class="muted mt-1">Customers will be sent here to post their review. You can change it later — your printed QR never changes.</p>
        <details class="mt-4 rounded-lg bg-slate-50 p-4 text-sm"><summary class="cursor-pointer font-medium">How do I find my Google review link?</summary>
            <ol class="mt-2 list-decimal space-y-1 pl-5"><li>Sign in to Google and open your Business Profile (search your business name on Google or open Google Maps).</li><li>Click “Ask for reviews” / “Get more reviews”.</li><li>Copy the link shown (it looks like https://g.page/r/…/review).</li></ol></details>
        <form method="POST" action="{{ route('onboarding.store', 3) }}" class="mt-6 space-y-4" x-data="{ url: @js(old('google_review_url', $profile->google_review_url)) }">@csrf
            <div><label class="label">Google review URL</label><input name="google_review_url" x-model="url" required class="input" placeholder="https://g.page/r/XXXX/review"></div>
            <a :href="url" target="_blank" rel="noopener" class="text-sm text-brand-700 underline" x-show="url && url.startsWith('https://')">Test Google Review Link ↗</a>
            <div class="flex gap-2"><a href="{{ route('onboarding.show', 2) }}" class="btn-secondary">Back</a><button class="btn-primary">Save & continue</button></div>
        </form>

    @elseif ($step === 4)
        <h1 class="h1">Customer questions</h1>
        <p class="muted mt-1">We start you with the default questions for your business category when there are any. You can also use AI, pick another template, or write your own. 3–5 short questions work best.</p>
        <div class="mt-4">@include('customer.partials.template-status', ['draft' => $draft, 'suggested' => $suggested, 'templates' => $templates, 'aiReady' => $aiReady])</div>
        <div class="mt-2 flex flex-wrap gap-2">
            @if ($aiReady)
                <form method="POST" action="{{ route('onboarding.store', 4) }}" @if ($draft && $draft->questions->isNotEmpty()) data-confirm="Replace the current questions with AI-generated ones?" @endif>@csrf<input type="hidden" name="action" value="ai"><button class="btn-primary">✨ Generate Questions with AI</button></form>
            @endif
            @if ($templates->isNotEmpty())
                <form method="POST" action="{{ route('onboarding.store', 4) }}" class="flex gap-2">@csrf<input type="hidden" name="action" value="template">
                    <select name="template_id" class="input">
                        @foreach ($templates as $t)
                            <option value="{{ $t->id }}" @selected((int) $t->id === (int) ($draft?->question_template_id ?? $suggested?->id))>{{ $t->name }}{{ $suggested && $suggested->id === $t->id ? ' — recommended' : '' }}</option>
                        @endforeach
                    </select><button class="btn-secondary">Use template</button></form>
            @endif
            @if ($campaign)<a href="{{ route('questionnaire.edit', $campaign) }}" class="btn-secondary">Open full question editor</a>@endif
        </div>
        <ol class="mt-6 space-y-2">
            @forelse ($draft?->questions ?? [] as $q)
                <li class="rounded-lg p-3 ring-1 ring-slate-200"><div class="font-medium">{{ $q->title }}</div><div class="text-xs text-slate-500">{{ label($q->type) }} {{ $q->is_required ? '· required' : '' }} {{ $q->options ? '· '.implode(', ', $q->options) : '' }}</div></li>
            @empty
                <li class="text-sm text-slate-400">No questions yet.</li>
            @endforelse
        </ol>
        <form method="POST" action="{{ route('onboarding.store', 4) }}" class="mt-6 flex gap-2">@csrf<input type="hidden" name="action" value="publish">
            <a href="{{ route('onboarding.show', 3) }}" class="btn-secondary">Back</a><button class="btn-primary" @disabled(! $draft || $draft->questions->isEmpty())>Use these questions & continue</button></form>

    @else
        <h1 class="h1">Preview & activate</h1>
        <p class="muted mt-1">This is what your customers will see after scanning your QR code.</p>
        @if ($campaign)
            <iframe src="{{ route('questionnaire.preview', $campaign) }}" class="mt-6 h-[560px] w-full rounded-xl ring-1 ring-slate-200" title="Preview"></iframe>
        @endif
        @unless ($account->trial_used)
            <div class="mt-6 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800 ring-1 ring-emerald-200">
                🎉 <strong>Free for {{ setting('trial.days', 7) }} days</strong> (or {{ setting('trial.ai_generations', 5) }} AI review drafts, whichever comes first). No card needed.
                After the trial, choose a paid plan to keep AI review drafting on. You can add more businesses later — each one gets its own QR and its own plan.
            </div>
        @endunless
        <form method="POST" action="{{ route('onboarding.store', 5) }}" class="mt-6 flex gap-2">@csrf
            <a href="{{ route('onboarding.show', 4) }}" class="btn-secondary">Back</a>
            <button class="btn-primary">Activate my QR {{ ! $account->trial_used ? '& start free trial' : '' }}</button>
        </form>
    @endif
    </div>
</div>
@endsection
