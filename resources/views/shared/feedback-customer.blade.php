{{-- "Customer" cell of the feedback lists: the name the customer typed, and the WhatsApp client when the review came from a WhatsApp link. $session --}}
@php $wa = $session->whatsappClientName(); @endphp
@if ($session->customer_name || $wa)
    <span class="block" style="white-space: normal; min-width: 8rem">
        {{ $session->customer_name ?: $wa }}
        @if ($wa)<span class="mt-0.5 block text-xs text-emerald-700">💬 WhatsApp{{ $session->customer_name && mb_strtolower($session->customer_name) !== mb_strtolower($wa) ? ': '.$wa : '' }}</span>@endif
    </span>
@else
    <span class="text-slate-400">—</span>
@endif
