@extends('layouts.reseller')
@section('title', 'Set up '.$account->name)
@section('content')
@php
    $hasProfile = (bool) $profile->exists;
    $servicesDone = $hasProfile && $profile->productsServices()->where('is_active', true)->exists();
    $questionsDone = $campaign && $campaign->active_questionnaire_version_id && $coverage['has_rating'] && ! $coverage['missing'];
    $paid = (bool) $current;
    $expired = $campaign && ! $current && $latest;
    $driver = \App\Support\RatingFlow::driver($questions);
    $driverMax = $driver ? \App\Support\RatingFlow::max($driver) : 5;
    $steps = [
        ['profile', '1. Business profile', $hasProfile],
        ['services', '2. Services', $servicesDone],
        ['questions', '3. Questions', $questionsDone],
        ['pay', '4. Pay', $paid],
        ['qr', '5. QR code', (bool) $live],
    ];
@endphp

<div class="flex flex-wrap items-center justify-between gap-3">
    <div>
        <a href="{{ route('reseller.customers.show', $account->id) }}" class="text-sm text-emerald-700">← {{ $account->name }}</a>
        <h1 class="h1 mt-1">Set up customer — {{ $account->name }}</h1>
        <p class="muted">{{ $account->owner?->name }} · {{ $account->owner?->email }} · {{ $account->owner?->mobile }}</p>
    </div>
    <a href="{{ route('reseller.customers.feedback', $account->id) }}" class="btn-secondary">⭐ All reviews & answers</a>
</div>

{{-- Business profiles of this customer (each has its own QR + subscription) --}}
<div class="mt-4 flex flex-wrap gap-2">
    @foreach ($profiles as $p)
        <a href="{{ route('reseller.customers.setup', [$account->id, 'profile' => $p->id]) }}"
           class="rounded-full px-3 py-1 text-sm ring-1 {{ $hasProfile && $profile->id === $p->id ? 'bg-emerald-700 text-white ring-emerald-700' : 'bg-white text-slate-700 ring-slate-200' }}">{{ $p->name }}</a>
    @endforeach
    <a href="{{ route('reseller.customers.setup', [$account->id, 'profile' => 'new']) }}" class="rounded-full px-3 py-1 text-sm text-emerald-700 ring-1 ring-emerald-200">+ Add business profile</a>
</div>

{{-- Progress --}}
<ol class="mt-4 grid gap-2 text-sm sm:grid-cols-5">
    @foreach ($steps as [$id, $label, $done])
        <li><a href="#{{ $id }}" class="block rounded-lg px-3 py-2 ring-1 {{ $done ? 'bg-emerald-50 text-emerald-800 ring-emerald-200' : 'bg-white text-slate-600 ring-slate-200' }}">{{ $done ? '✅' : '○' }} {{ $label }}</a></li>
    @endforeach
</ol>

@if ($errors->any())
    <div class="mt-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800 ring-1 ring-rose-200">
        @foreach ($errors->all() as $e)
            <div>{{ $e }}</div>
        @endforeach
    </div>
@endif

{{-- ============================ 1. Business profile ============================ --}}
<form id="profile" method="POST" action="{{ route('reseller.customers.setup.profile', $account->id) }}" enctype="multipart/form-data" class="card mt-6 space-y-4">@csrf
    <input type="hidden" name="profile_id" value="{{ $profile->id }}">
    <h2 class="h2">1. Business profile</h2>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Business name</label><input name="name" required class="input" value="{{ old('name', $profile->name ?? $account->name) }}"></div>
        <div><label class="label">Owner / main person name</label><input name="owner_name" class="input" value="{{ old('owner_name', $profile->exists ? $profile->owner_name : $account->owner?->name) }}" placeholder="e.g. Dr. Prerna Parekh"></div>
        <div><label class="label">Industry</label>
            <select name="industry_id" class="input">
                <option value="">Other (type below)</option>
                @foreach ($industries as $i)
                    <option value="{{ $i->id }}" @selected(old('industry_id', $profile->industry_id) == $i->id)>{{ $i->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="label">Other industry (if not in the list)</label><input name="custom_industry" class="input" value="{{ old('custom_industry', $profile->custom_industry) }}"></div>
        <div><label class="label">Review page language</label>
            <select name="preferred_language" class="input">
                @foreach ($languages as $c => $n)
                    <option value="{{ $c }}" @selected(old('preferred_language', $profile->preferred_language ?: 'en') === $c)>{{ $n }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="label">City</label><input name="city" required class="input" value="{{ old('city', $profile->city) }}"></div>
        <div><label class="label">State</label><input name="state" required class="input" value="{{ old('state', $profile->state) }}"></div>
        <div class="sm:col-span-2"><label class="label">Address</label><input name="address" class="input" value="{{ old('address', $profile->address) }}"></div>
        <div><label class="label">Contact number</label><input name="contact_number" class="input" value="{{ old('contact_number', $profile->exists ? $profile->contact_number : $account->owner?->mobile) }}"></div>
        <div><label class="label">Website</label><input name="website" class="input" value="{{ old('website', $profile->website) }}" placeholder="https://"></div>
        <div class="sm:col-span-2"><label class="label">Google review link</label><input name="google_review_url" required class="input" value="{{ old('google_review_url', $profile->google_review_url) }}" placeholder="https://g.page/r/XXXX/review">
            <p class="help">Google Business Profile → “Ask for reviews” → copy the link. 4–5★ customers are sent here.</p></div>
        <div class="sm:col-span-2"><label class="label">Short description (helps the AI write better questions)</label><textarea name="description" rows="2" class="input">{{ old('description', $profile->description) }}</textarea></div>
        <div><label class="label">Logo (optional)</label>
            <div class="flex items-center gap-3">
                @if ($hasProfile && ($logo = $profile->logoUrl()))<img src="{{ $logo }}" alt="Logo" class="h-12 w-12 rounded-full bg-white object-contain ring-1 ring-slate-200">@endif
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="input">
            </div>
            @if ($hasProfile && $profile->logo_path)<label class="mt-2 flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" name="remove_logo" value="1" class="rounded"> Remove the current logo</label>@endif
            <p class="help">Saved in the business folder on the website: /{{ $profile->slug ?: 'business-name' }}/logo/</p></div>
    </div>
    <button class="btn bg-emerald-700 text-white">{{ $hasProfile ? 'Save profile' : 'Create profile & continue' }}</button>
</form>

@if ($hasProfile)
{{-- ============================ 2. Services ============================ --}}
@php
    $items = $profile->productsServices()->where('is_active', true)->orderBy('sort_order')->get();
@endphp
<form id="services" method="POST" action="{{ route('reseller.customers.setup.services', [$account->id, $profile->id]) }}" class="card mt-6 space-y-4">@csrf
    <h2 class="h2">2. Services & products</h2>
    <p class="muted text-sm">Customers pick the one they used, so their review mentions what actually happened. Type a comma (or press Enter) to start the next one. You can also paste a list like “Haircut, Facial, Hair colour”.</p>
    @include('reseller.customers._service-items', ['items' => old('items', $items->map->only(['id', 'name', 'type'])->values()->all())])
    <button class="btn bg-emerald-700 text-white">Save services</button>
</form>

{{-- ============================ 3. Questions ============================ --}}
<div id="questions" class="card mt-6 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="h2">3. Questions & answer options (by rating)</h2>
            <p class="muted text-sm">Flow on the QR page: ⭐ Rating → Service → these questions for that rating → 2 AI reviews + write own.
                @if ($published) Live version: v{{ $published->version }} (published {{ $published->published_at?->format('d M Y H:i') }}). @else Not published yet. @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('reseller.customers.setup.questions.action', [$account->id, $profile->id, 'recommended']) }}">@csrf
                <button class="btn-secondary">Add recommended questions</button></form>
            <form method="POST" action="{{ route('reseller.customers.setup.questions.action', [$account->id, $profile->id, 'publish']) }}">@csrf
                <button class="btn bg-emerald-700 text-white">Publish</button></form>
        </div>
    </div>

    <div class="rounded-xl p-4 ring-1 ring-slate-200" style="background: #FAF5F0">
        <h3 class="font-semibold">✨ Generate questions with AI</h3>
        <p class="muted mt-1 text-sm">Replaces the draft with questions and answer options written for {{ $profile->name }}, based on its industry and services. Used {{ $aiUsage[0] }} / {{ $aiUsage[1] }} this month.</p>
        @if ($aiReady)
            <form method="POST" action="{{ route('reseller.customers.setup.questions.action', [$account->id, $profile->id, 'ai']) }}" class="mt-3 flex flex-wrap items-center gap-2" data-confirm="Replace the current draft questions with AI-generated ones?">@csrf
                <select name="count" class="input" style="width: auto" aria-label="Number of questions">@foreach (range(3, 8) as $n)<option value="{{ $n }}" @selected($n === $defaultQuestions)>{{ $n }} questions</option>@endforeach</select>
                <select name="language" class="input" style="width: auto" aria-label="Language">@foreach ($languages as $c => $n)<option value="{{ $c }}" @selected($profile->preferred_language === $c)>{{ $n }}</option>@endforeach</select>
                <button class="btn bg-emerald-700 text-white" @disabled($aiUsage[0] >= $aiUsage[1])>Generate questions with AI</button>
            </form>
        @else
            <p class="mt-2 text-sm text-amber-800">AI has not been switched on yet. Please contact {{ \App\Support\Brand::NAME }} support. Until then, use a template or add questions manually.</p>
        @endif
    </div>

    @include('customer.partials.template-status', ['draft' => $draft, 'suggested' => $suggested, 'templates' => $templates, 'aiReady' => $aiReady])

    @if ($templates->isNotEmpty())
        <form method="POST" action="{{ route('reseller.customers.setup.questions.action', [$account->id, $profile->id, 'template']) }}" class="flex flex-wrap items-center gap-2" data-confirm="Replace the current draft questions with this template?">@csrf
            <label class="text-sm text-slate-600">Template</label>
            <select name="template_id" class="input max-w-md">
                @foreach ($templates as $t)
                    <option value="{{ $t->id }}" @selected((int) $t->id === (int) ($draft?->question_template_id ?? $suggested?->id))>{{ $t->name }} (v{{ $t->version }}){{ $suggested && $suggested->id === $t->id ? ' — recommended' : '' }}</option>
                @endforeach
            </select>
            <button class="btn-secondary">Apply template</button>
        </form>
    @endif

    {{-- Flow check --}}
    <div class="grid gap-2 text-sm sm:grid-cols-4">
        <div class="rounded-lg p-2 ring-1 {{ $coverage['has_rating'] ? 'bg-emerald-50 ring-emerald-200' : 'bg-rose-50 ring-rose-200' }}">{{ $coverage['has_rating'] ? '✅' : '❌' }} Star rating question</div>
        @foreach (['good' => 'Good', 'average' => 'Average', 'poor' => 'Poor'] as $b => $n)
            <div class="rounded-lg p-2 ring-1 {{ $coverage[$b] ? 'bg-emerald-50 ring-emerald-200' : 'bg-rose-50 ring-rose-200' }}">{{ $coverage[$b] ? '✅' : '❌' }} {{ $n }} {{ \App\Support\RatingFlow::rangeLabel($b, $driverMax) }}: {{ $coverage[$b] }}</div>
        @endforeach
    </div>

    <ol class="space-y-3">
        @forelse ($questions as $q)
            <li class="rounded-lg p-3 ring-1 ring-slate-200" x-data="{ edit: false }">
                <div class="flex items-start gap-3" x-show="!edit">
                    <span class="w-6 pt-0.5 text-sm text-slate-400">{{ $loop->iteration }}.</span>
                    <div class="flex-1">
                        <div class="font-medium {{ $q->is_active ? '' : 'text-slate-400 line-through' }}">{{ $q->title }}</div>
                        <div class="mt-1 flex flex-wrap gap-1 text-xs">
                            @if ($driver && $q->id === $driver->id)
                                <span class="badge-green">⭐ Overall rating — decides the next questions</span>
                            @elseif ($q->show_for)
                                @foreach ($q->show_for as $b)
                                    <span class="{{ ['poor' => 'badge-red', 'average' => 'badge-amber', 'good' => 'badge-green'][$b] ?? 'badge-gray' }}">{{ \App\Support\RatingFlow::describe($b, $driverMax) }}</span>
                                @endforeach
                            @else
                                <span class="badge-gray">Asked to everyone</span>
                            @endif
                            <span class="text-slate-500">{{ label($q->type) }}{{ $q->options ? ' · '.implode(' / ', $q->options) : '' }}{{ $q->allow_other ? ' · +Other' : '' }}</span>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2 text-sm">
                        <form method="POST" action="{{ route('reseller.customers.setup.questions.move', [$account->id, $profile->id, $q->id, 'up']) }}">@csrf<button class="text-slate-500" title="Move up" @disabled($loop->first)>▲</button></form>
                        <form method="POST" action="{{ route('reseller.customers.setup.questions.move', [$account->id, $profile->id, $q->id, 'down']) }}">@csrf<button class="text-slate-500" title="Move down" @disabled($loop->last)>▼</button></form>
                        <button type="button" @click="edit = true" class="text-emerald-700">Edit</button>
                        <form method="POST" action="{{ route('reseller.customers.setup.questions.destroy', [$account->id, $profile->id, $q->id]) }}" data-confirm="Delete this question?">@csrf @method('DELETE')<button class="text-rose-600">Delete</button></form>
                    </div>
                </div>
                <div x-show="edit" x-cloak>
                    @include('customer.partials.question-form', ['q' => $q, 'action' => route('reseller.customers.setup.questions.update', [$account->id, $profile->id, $q->id]), 'method' => 'PUT'])
                    <button type="button" @click="edit = false" class="mt-2 text-sm text-slate-500 underline">Cancel</button>
                </div>
            </li>
        @empty
            <li class="rounded-lg p-4 text-center text-sm text-slate-500 ring-1 ring-slate-200">No questions yet — {{ $templates->isNotEmpty() ? 'apply a template, ' : '' }}{{ $aiReady ? 'click “Generate with AI”, ' : '' }}or click “Add recommended questions”.</li>
        @endforelse
    </ol>

    <details class="rounded-lg p-3 ring-1 ring-slate-200">
        <summary class="cursor-pointer text-sm font-medium text-emerald-700">+ Add a question</summary>
        @include('customer.partials.question-form', ['q' => new \App\Models\Question(['type' => 'multi_select', 'is_active' => true, 'scale' => 5]), 'action' => route('reseller.customers.setup.questions.store', [$account->id, $profile->id]), 'method' => 'POST'])
    </details>
    <p class="help">Changes go live only after <strong>Publish</strong>. The order above is the order customers see, and the AI review follows it.</p>
</div>

{{-- ============================ 4. Pay ============================ --}}
<div id="pay" class="card mt-6 space-y-3">
    <h2 class="h2">4. Subscription</h2>
    @if ($current)
        <p class="text-sm">✅ <strong>{{ $current->snapshot('name') ?? ($current->is_trial ? 'Free trial' : 'Active plan') }}</strong>
            — valid until {{ $current->expires_at?->format('d M Y') }} · AI drafts left: {{ $current->aiRemaining() }}</p>
        <a href="{{ route('reseller.customers.pay', [$account->id, 'campaign' => $campaign->id, 'plan' => $current->snapshot('plan_id')]) }}" class="btn-secondary">Renew / extend</a>
    @elseif ($expired)
        <p class="rounded bg-rose-50 p-3 text-sm text-rose-800">⏳ Subscription expired on {{ $latest->expires_at?->format('d M Y') }}. Scanning the QR now shows a “subscription renewal required” message.</p>
        <a href="{{ route('reseller.customers.pay', [$account->id, 'campaign' => $campaign->id, 'plan' => $latest->snapshot('plan_id')]) }}" class="btn bg-emerald-700 text-white">Pay renewal</a>
    @else
        <p class="text-sm text-slate-600">No subscription yet. The QR code is generated as soon as the payment is verified.</p>
        @unless ($questionsDone)
            <p class="rounded bg-amber-50 p-3 text-sm text-amber-800">Finish and <strong>Publish</strong> the questions (step 3) before paying, so the QR works from the first scan.</p>
        @endunless
        <a href="{{ route('reseller.customers.pay', [$account->id, 'campaign' => $campaign->id]) }}" class="btn bg-emerald-700 text-white">Pay subscription & generate QR</a>
    @endif
</div>

{{-- ============================ 5. QR code ============================ --}}
<div id="qr" class="card mt-6">
    <h2 class="h2">5. QR code</h2>
    @if ($live)
        <div class="mt-3 flex flex-wrap items-start gap-6">
            <img src="{{ $qr }}" alt="QR code for {{ $profile->name }}" class="h-48 w-48 rounded-lg ring-1 ring-slate-200">
            <div class="space-y-2 text-sm">
                <p>Review link: <a href="{{ $campaign->publicUrl() }}" target="_blank" rel="noopener" class="break-all text-emerald-700 underline">{{ $campaign->publicUrl() }}</a></p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('reseller.customers.setup.qr', [$account->id, $profile->id, 'png']) }}" class="btn-secondary">Download PNG</a>
                    <a href="{{ route('reseller.customers.setup.qr', [$account->id, $profile->id, 'pdf']) }}" class="btn-secondary">A4 poster (PDF)</a>
                    <a href="{{ route('reseller.customers.setup.qr', [$account->id, $profile->id, 'print']) }}" class="btn-secondary">4×6 print artwork (PDF)</a>
                </div>
                <p class="help">The QR never changes. Renewing the subscription keeps the same printed QR working.</p>
            </div>
        </div>
    @elseif ($paid)
        <p class="mt-2 text-sm text-amber-800">Paid ✅ — publish the questions (step 3) and the QR code appears here.</p>
    @else
        <p class="mt-2 text-sm text-slate-500">The QR code is generated after payment (step 4).</p>
    @endif
</div>

{{-- ============================ Reviews & answers ============================ --}}
<div id="reviews" class="card mt-6">
    <div class="flex items-center justify-between">
        <h2 class="h2">Reviews & answers ({{ $feedbackCount }})</h2>
        <a href="{{ route('reseller.customers.feedback', $account->id) }}" class="text-sm text-emerald-700">See all →</a>
    </div>
    <div class="mt-3 overflow-x-auto">
    <table class="table w-full text-sm">
        <thead><tr><th>Date</th><th>Rating</th><th>Service</th><th>Review</th><th></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($feedback as $s)
            <tr class="align-top hover:bg-slate-50">
                <td class="text-slate-500">{{ $s->completed_at?->format('d M Y') }}<div class="text-xs text-slate-400">{{ $s->completed_at?->format('h:i A') }}</div></td>
                <td>@include('shared.rating', ['session' => $s])</td>
                <td title="{{ $s->productService?->name }}">{{ \Illuminate\Support\Str::limit($s->productService?->name ?? '—', 28, '...') }}</td>
                <td>{{ \App\View\Cells::text($s->review_text, 90) }}</td>
                <td class="text-right"><a href="{{ route('reseller.customers.feedback.show', [$account->id, $s->uuid]) }}" class="text-emerald-700 hover:underline">View →</a></td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-6 text-center text-slate-400">No feedback yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endif

@if ($step)
<script>document.addEventListener('DOMContentLoaded', () => document.getElementById(@js($step))?.scrollIntoView({ behavior: 'smooth', block: 'start' }));</script>
@endif
@endsection
