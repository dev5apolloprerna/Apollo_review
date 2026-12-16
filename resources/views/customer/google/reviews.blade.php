@extends('layouts.app')
@section('title', 'Google Reviews')
@section('content')
<div class="mb-4 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="h1">Google reviews</h1>
        <p class="muted">Reviews from your Google Business Profiles. Reply in one click: AI writes an SEO-friendly reply, you check it and post it to Google.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('google.locations.index') }}" class="btn-secondary">Google profiles</a>
        <a href="{{ route('google.connect') }}" class="btn-secondary">+ Connect Google account</a>
    </div>
</div>

@foreach ($needsReconnect as $ga)
    <div class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
        Google access for <strong>{{ $ga->email }}</strong> has expired, so its reviews are not updating.
        <a href="{{ route('google.connect') }}" class="font-semibold underline">Reconnect</a>
    </div>
@endforeach

@if (! $hasGoogle)
    <div class="card p-8 text-center">
        <h2 class="h2">Connect your Google Business Profile</h2>
        <p class="muted mx-auto mt-2 max-w-xl">Sign in with the Google account that owns or manages your business on Google. You can connect several Google accounts and choose which profiles to show here.</p>
        <a href="{{ route('google.connect') }}" class="btn-primary mt-4">Connect Google account</a>
    </div>
@elseif ($locations->isEmpty())
    <div class="card p-8 text-center">
        <h2 class="h2">No Business Profiles to show</h2>
        <p class="muted mx-auto mt-2 max-w-xl">We did not find a Business Profile in your connected Google account(s), or all profiles are hidden. Profiles must be verified on Google to show reviews.</p>
        <a href="{{ route('google.locations.index') }}" class="btn-primary mt-4">Manage Google profiles</a>
    </div>
@else
    <div class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('google.reviews.index') }}" class="card p-4 hover:ring-2"><div class="text-xs text-slate-500">All reviews</div><div class="text-2xl font-bold">{{ $stats['total'] }}</div></a>
        <a href="{{ route('google.reviews.index', ['status' => 'unreplied']) }}" class="card p-4 hover:ring-2 {{ request('status') === 'unreplied' ? 'ring-2' : '' }}"><div class="text-xs text-slate-500">Waiting for a reply</div><div class="text-2xl font-bold text-amber-700">{{ $stats['unreplied'] }}</div></a>
        <div class="card p-4"><div class="text-xs text-slate-500">Average rating</div><div class="text-2xl font-bold">{{ $stats['average'] ? number_format($stats['average'], 1).' ★' : '—' }}</div></div>
        <div class="card p-4"><div class="text-xs text-slate-500">Free AI replies left this month</div><div class="text-2xl font-bold">{{ $freeReplies }}</div></div>
    </div>

    <form class="mb-4 flex flex-wrap gap-2">
        @if ($locations->count() > 1)
            <select name="location" class="input w-auto" aria-label="Business profile">
                <option value="">All profiles</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(request('location') == $l->id)>{{ $l->title }}{{ $l->city ? ' — '.$l->city : '' }}</option>@endforeach
            </select>
        @endif
        <select name="status" class="input w-auto" aria-label="Reply status">
            <option value="">Replied &amp; unreplied</option>
            <option value="unreplied" @selected(request('status') === 'unreplied')>Not replied</option>
            <option value="replied" @selected(request('status') === 'replied')>Replied</option>
        </select>
        <select name="rating" class="input w-auto" aria-label="Rating">
            <option value="">Any rating</option>
            @foreach ([5, 4, 3, 2, 1] as $r)<option value="{{ $r }}" @selected(request('rating') === (string) $r)>{{ $r }} ★</option>@endforeach
        </select>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search text or name" class="input w-auto">
        <button class="btn-secondary">Filter</button>
        @if (request()->hasAny(['location', 'status', 'rating', 'q']))<a href="{{ route('google.reviews.index') }}" class="btn-secondary">Clear</a>@endif
    </form>

    <div class="space-y-4">
        @forelse ($reviews as $review)
            @php $focus = (int) session('focus_review') === $review->id; @endphp
            <article id="review-{{ $review->id }}" class="card p-5 {{ $focus ? 'ring-2' : '' }}">
                <header class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        @if ($review->reviewer_photo_url && ! $review->is_anonymous)
                            <img src="{{ $review->reviewer_photo_url }}" alt="" class="h-10 w-10 rounded-full" referrerpolicy="no-referrer" loading="lazy">
                        @else
                            <div class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 font-semibold text-slate-600">{{ mb_strtoupper(mb_substr($review->displayName(), 0, 1)) }}</div>
                        @endif
                        <div>
                            <div class="font-semibold">{{ $review->displayName() }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $review->review_created_at?->format('d M Y') }}
                                @if ($locations->count() > 1) · {{ $review->location->title }}@endif
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($review->star_rating)
                            <span class="text-lg text-amber-500" aria-label="{{ $review->star_rating }} out of 5 stars">{{ str_repeat('★', $review->star_rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $review->star_rating) }}</span></span>
                        @endif
                        @if ($review->has_reply)
                            <span class="badge-green">Replied</span>
                        @else
                            <span class="badge-amber">Not replied</span>
                        @endif
                    </div>
                </header>

                <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $review->comment ?: 'Rating only — no written review.' }}</p>

                @if ($focus)
                    @foreach (['ai', 'reply'] as $field)
                        @error($field)<p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800 ring-1 ring-rose-200" role="alert">{{ $message }}</p>@enderror
                    @endforeach
                @endif

                <div class="mt-4 border-t border-slate-100 pt-4">
                    @if ($review->has_reply)
                        {{-- Existing reply: show it, allow edit / delete --}}
                        <div class="rounded-lg bg-slate-50 p-3 text-sm">
                            <div class="mb-1 text-xs font-semibold text-slate-500">
                                Your reply · {{ $review->reply_updated_at?->format('d M Y') }}
                                {{ $review->replied_via === 'app' ? '· posted from here' : '' }}
                            </div>
                            <p class="whitespace-pre-line text-slate-700">{{ $review->reply_comment }}</p>
                        </div>
                        <details class="mt-3" @if ($focus && $errors->has('reply')) open @endif>
                            <summary class="cursor-pointer text-sm font-semibold text-slate-600">Edit reply</summary>
                            <form method="POST" action="{{ route('google.reviews.reply', $review) }}" class="mt-2 space-y-2">@csrf @method('PUT')
                                <textarea name="reply" rows="4" maxlength="4000" class="input" required>{{ $focus ? old('reply', $review->reply_comment) : $review->reply_comment }}</textarea>
                                <div class="flex flex-wrap gap-2">
                                    <button class="btn-primary" data-loading="Updating…">Update reply on Google</button>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('google.reviews.reply.destroy', $review) }}" class="mt-2" data-confirm="Delete your reply from Google?">@csrf @method('DELETE')
                                <button class="text-sm font-semibold text-rose-700 hover:underline">Delete reply</button>
                            </form>
                        </details>
                    @else
                        @php $draft = $focus ? old('reply', $review->ai_reply_draft) : $review->ai_reply_draft; @endphp
                        @if ($draft !== null && $draft !== '')
                            {{-- AI draft ready: user can edit, post, or regenerate --}}
                            <form method="POST" action="{{ route('google.reviews.reply', $review) }}" class="space-y-2">@csrf @method('PUT')
                                <label class="label" for="reply-{{ $review->id }}">Reply {{ $review->ai_reply_draft ? '(AI draft — edit before posting if you like)' : '' }}</label>
                                <textarea id="reply-{{ $review->id }}" name="reply" rows="5" maxlength="4000" class="input" required>{{ $draft }}</textarea>
                                <button class="btn-primary" data-loading="Posting…">Post reply to Google</button>
                            </form>
                            <form method="POST" action="{{ route('google.reviews.ai', $review) }}" class="mt-2">@csrf
                                <button class="btn-secondary" data-loading="Writing a new reply…">↻ Regenerate with AI</button>
                            </form>
                        @else
                            <div class="flex flex-wrap items-center gap-2">
                                <form method="POST" action="{{ route('google.reviews.ai', $review) }}">@csrf
                                    <button class="btn-primary" data-loading="Writing reply…">✨ Reply with AI</button>
                                </form>
                                <details class="w-full sm:w-auto">
                                    <summary class="btn-secondary cursor-pointer list-none">Write my own reply</summary>
                                    <form method="POST" action="{{ route('google.reviews.reply', $review) }}" class="mt-2 space-y-2 sm:min-w-[32rem]">@csrf @method('PUT')
                                        <textarea name="reply" rows="4" maxlength="4000" class="input" required></textarea>
                                        <button class="btn-primary" data-loading="Posting…">Post reply to Google</button>
                                    </form>
                                </details>
                            </div>
                        @endif
                    @endif
                </div>
            </article>
        @empty
            <div class="card p-8 text-center muted">No reviews match these filters.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $reviews->links() }}</div>
@endif
@endsection

@push('scripts')
<script>
    // Show progress on the AI / post buttons and stop double submits (AI replies take a few seconds).
    document.addEventListener('submit', function (e) {
        const btn = e.submitter && e.submitter.matches('[data-loading]') ? e.submitter : e.target.querySelector('button[data-loading]');
        if (!btn || e.defaultPrevented) return;
        btn.disabled = true;
        btn.textContent = btn.dataset.loading;
    });
</script>
@endpush
