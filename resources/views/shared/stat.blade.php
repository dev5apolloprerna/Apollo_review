<div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
    <div class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</div>
    <div class="mt-1 text-2xl font-bold text-slate-900">{{ $value }}</div>
    @isset($hint)<div class="mt-1 text-xs text-slate-400">{{ $hint }}</div>@endisset
</div>
