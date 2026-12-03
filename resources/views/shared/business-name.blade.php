{{--
    Business logo + name for tables and headers. The logo comes from <web root>/<business-slug>/logo/ (older logos from
    storage/app/public); without a logo, or if it fails to load, the first letter of the name is shown.
    Expects: $profile (BusinessProfile|null), optional $fallback (name when there is no profile), $limit (chars), $sub (small second line)
--}}
@php
    $name = $profile?->name ?? $fallback ?? '—';
    $logo = $profile?->logoUrl();
    $initial = mb_strtoupper(mb_substr(trim((string) $name), 0, 1)) ?: '?';
    $limit = (int) ($limit ?? 32);
@endphp
<span class="inline-flex min-w-0 max-w-xs items-center gap-2 align-middle" title="{{ $name }}">
    <span class="relative grid h-8 w-8 shrink-0 place-items-center overflow-hidden rounded-full bg-slate-100 text-xs font-semibold text-slate-500 ring-1 ring-slate-200">
        {{ $initial }}
        @if ($logo)<img src="{{ $logo }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full bg-white object-contain p-0.5" onerror="this.remove()">@endif
    </span>
    <span class="min-w-0">
        <span class="block truncate font-medium text-slate-800">{{ \Illuminate\Support\Str::limit($name, $limit, '...') }}</span>
        @if (! empty($sub))<span class="block truncate text-xs text-slate-400">{{ \Illuminate\Support\Str::limit($sub, $limit, '...') }}</span>@endif
    </span>
</span>
