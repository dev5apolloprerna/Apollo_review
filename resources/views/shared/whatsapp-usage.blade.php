{{-- Message balance. $summary: ['purchased', 'used', 'available']. "Allocated" = free trial + plan messages + packages. --}}
@php $pct = $summary['purchased'] ? min(100, (int) round(100 * $summary['used'] / $summary['purchased'])) : 0; @endphp
<div class="grid grid-cols-3 gap-4 text-center sm:text-left">
    <div><div class="text-xs text-slate-500">Total allocated</div><div class="mt-1 text-xl font-bold">{{ number_format($summary['purchased']) }}</div></div>
    <div><div class="text-xs text-slate-500">Used</div><div class="mt-1 text-xl font-bold">{{ number_format($summary['used']) }}</div></div>
    <div><div class="text-xs text-slate-500">Available</div><div class="mt-1 text-xl font-bold">{{ number_format($summary['available']) }}</div></div>
</div>
<div class="mt-4 w-full overflow-hidden rounded-full bg-slate-100 ring-1 ring-slate-200" style="height: 12px" role="progressbar" aria-label="WhatsApp messages used" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}">
    <div class="rounded-full" style="height: 100%; width: {{ $pct }}%; background: {{ $pct >= 90 ? '#be123c' : '#682D43' }}"></div>
</div>
<p class="mt-2 text-xs text-slate-500">{{ $pct }}% used</p>
