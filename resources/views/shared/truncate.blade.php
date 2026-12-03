{{--
    Long text inside a table cell: wraps within the column (tables default to no-wrap), is cut after $limit characters
    with "...", shows the full text on hover and has a "Read more / Show less" toggle.
    Expects: $text (string|null), $limit (int, default 90)
--}}
@php
    $full = trim(preg_replace('/\s+/u', ' ', (string) ($text ?? '')));
    $limit = max(10, (int) ($limit ?? 90));
    $long = mb_strlen($full) > $limit;
@endphp
@if ($full === '')
    <span class="text-slate-400">—</span>
@elseif (! $long)
    <span class="block break-words leading-snug" style="white-space: normal; min-width: 10rem; max-width: 28rem">{{ $full }}</span>
@else
    <span x-data="{ open: false }" class="block break-words leading-snug" style="white-space: normal; min-width: 12rem; max-width: 28rem">
        <span x-show="!open" title="{{ $full }}">{{ rtrim(mb_substr($full, 0, $limit)) }}...</span>
        <span x-show="open" x-cloak>{{ $full }}</span>
        <button type="button" @click.prevent.stop="open = !open" class="ml-1 whitespace-nowrap text-xs font-semibold text-slate-500 underline decoration-dotted hover:text-slate-800" x-text="open ? 'Show less' : 'Read more'">Read more</button>
    </span>
@endif
