{{-- One customer's feedback: answers, comments, AI review drafts and what they did next. Used by the business and admin panels. --}}
@php
    $eventLabels = [
        'started' => 'Started the questionnaire', 'completed' => 'Submitted answers', 'ai_requested' => 'Asked AI to write a review',
        'regenerated' => 'Asked AI for another version', 'ai_success' => 'AI review draft created', 'ai_failed' => 'AI draft failed',
        'copied' => 'Copied the review text', 'write_own' => 'Chose to write own review', 'google_click' => 'Opened the Google review page',
        'review_submitted' => 'Submitted the review / feedback', 'review_to_google' => 'Saved the review and went to Google',
    ];
@endphp
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="h2">Answers</h2>
                @if ($waClient = $session->whatsappClientName())
                    <p class="mt-1 inline-flex flex-wrap items-center gap-2 rounded-lg bg-emerald-50 px-3 py-1.5 text-sm text-emerald-800 ring-1 ring-emerald-200">
                        <span>💬 From WhatsApp review link</span><span>·</span><span>Client: <strong>{{ $waClient }}</strong></span>
                        @if ($session->whatsappMessage?->client?->mobile)<span class="text-emerald-700">{{ \App\Services\Whatsapp\WhatsappCloud::international($session->whatsappMessage->client->mobile) }}</span>@endif
                    </p>
                @endif
                <div class="muted">@if ($session->customer_name)<span class="font-medium text-slate-700">{{ $session->customer_name }}</span> · @endif{{ $session->campaign->name }} · {{ $session->completed_at?->format('d M Y, h:i A') }}@if ($session->productService) · {{ $session->productService->name }}@endif · {{ strtoupper($session->language) }}</div>
            </div>
            <div class="text-right text-sm">
                <div>@include('shared.rating', ['session' => $session])</div>
                @if ($session->sentiment)<div class="mt-1 text-xs text-slate-500">Sentiment: {{ label($session->sentiment) }}</div>@endif
            </div>
        </div>
        <dl class="mt-4 divide-y divide-slate-100">
            @forelse ($session->answers->sortBy(fn ($a) => $a->question?->sort_order) as $a)
                <div class="py-3">
                    <dt class="text-sm text-slate-500">{{ $a->question?->title ?? 'Question removed' }}
                        @if ($a->question?->show_for)<span class="ml-1 text-[11px] text-slate-400">(follow-up for {{ implode(' / ', array_map('ucfirst', $a->question->show_for)) }} rating)</span>@endif
                    </dt>
                    <dd class="mt-0.5 font-medium text-slate-900">
                        @if (in_array($a->question?->type, ['star_rating'], true))
                            <span class="text-amber-500">{{ str_repeat('★', (int) $a->value) }}</span><span class="text-slate-300">{{ str_repeat('★', max(0, ($a->question->scale ?: 5) - (int) $a->value)) }}</span> {{ $a->value }}/{{ $a->question->scale ?: 5 }}
                        @elseif ($a->question?->type === 'emoji_rating')
                            {{ ['😞', '🙁', '😐', '🙂', '😄'][(int) $a->value - 1] ?? '' }} {{ $a->value }}/5
                        @else
                            {{ is_array($a->value) ? implode(', ', $a->value) : $a->value }}
                        @endif
                        @if ($a->other_text) — “{{ $a->other_text }}”@endif
                    </dd>
                </div>
            @empty
                <p class="py-3 text-sm text-slate-400">No answers recorded.</p>
            @endforelse
            @if ($session->additional_comments)
                <div class="py-3"><dt class="text-sm text-slate-500">Additional comments</dt><dd class="mt-0.5 whitespace-pre-line">{{ $session->additional_comments }}</dd></div>
            @endif
        </dl>
    </div>

    <div class="space-y-6">
        <div class="card">
            <h2 class="h2">Review written by the customer</h2>
            @if ($session->review_text)
                <blockquote class="mt-3 whitespace-pre-line rounded-lg bg-emerald-50 p-3 text-sm ring-1 ring-emerald-100">{{ $session->review_text }}</blockquote>
            @else
                <p class="mt-2 text-sm text-slate-400">{{ $session->review_submitted_at ? 'Submitted without review text (feedback only).' : 'No final review text saved.' }}</p>
            @endif
            <p class="mt-2 text-xs text-slate-500">
                @if ($session->google_redirected_at)➡️ Went to your Google review page on {{ $session->google_redirected_at->format('d M Y, h:i A') }} (Google does not tell us whether it was posted).
                @elseif ($session->review_submitted_at)Kept as private feedback.
                @endif
            </p>
        </div>
        {{-- Review drafts and activity: on the full page only, not in the "View full review" popup ($popup). --}}
        @unless ($popup ?? false)
        <div class="card">
            <h2 class="h2">Review drafts</h2>
            <p class="muted">AI suggestions the customer could edit and post on Google. Apollo Review cannot see whether it was actually posted.</p>
            @forelse ($session->drafts as $d)
                <blockquote class="mt-3 whitespace-pre-line rounded-lg bg-slate-50 p-3 text-sm"><span class="text-xs text-slate-400">Draft #{{ $d->attempt }} · {{ $d->created_at?->format('d M, h:i A') }}</span><br>{{ $d->content }}</blockquote>
            @empty
                <p class="mt-3 text-sm text-slate-400">No AI draft — the customer wrote their own or skipped.</p>
            @endforelse
        </div>
        <div class="card">
            <h2 class="h2">What the customer did</h2>
            <ol class="mt-3 space-y-2 text-sm">
                @forelse ($session->events->sortBy('id') as $e)
                    <li class="flex gap-2"><span class="w-16 shrink-0 text-xs text-slate-400">{{ $e->created_at?->format('h:i A') }}</span><span>{{ $eventLabels[$e->type] ?? label($e->type) }}</span></li>
                @empty
                    <li class="text-slate-400">No activity recorded.</li>
                @endforelse
            </ol>
        </div>
        @endunless
    </div>
</div>
