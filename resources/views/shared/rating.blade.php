{{-- Overall rating + rating group for a feedback session. Usage: @include('shared.rating', ['session' => $s]) --}}
@php
    $r = $session->overall_rating;
    $max = $session->overall_rating_max ?: 5;
    $b = $session->rating_bucket;
    $cls = ['poor' => 'badge-red', 'average' => 'badge-amber', 'good' => 'badge-green'][$b] ?? 'badge-gray';
@endphp
@if ($r)
    <span class="whitespace-nowrap"><span class="text-amber-500" aria-hidden="true">★</span> {{ $r }}/{{ $max }}</span>
    <span class="{{ $cls }} ml-1">{{ \App\Support\RatingFlow::BUCKETS[$b] ?? '—' }}</span>
@else
    <span class="text-slate-400">—</span>
@endif
