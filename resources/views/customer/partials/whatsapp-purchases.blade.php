{{-- The business's own package purchases and renewals. $rows --}}
@include('shared.table', ['rows' => $rows, 'columns' => [
    'Purchased' => fn ($p) => $p->created_at->format('d M Y'), 'Package' => fn ($p) => $p->package_name, 'Messages' => fn ($p) => number_format($p->messages_total),
    'Used' => fn ($p) => number_format($p->messages_used), 'Amount' => fn ($p) => inr($p->amount_paid), 'Transaction ID' => fn ($p) => $p->payment?->gateway_payment_id ?? '—',
    'Payment' => fn ($p) => ($p->source ?? 'package') === 'trial' ? badge('free') : badge($p->payment?->status ?? 'paid'), 'Expires' => fn ($p) => $p->expires_at->format('d M Y'), 'Status' => fn ($p) => badge($p->displayStatus()),
    'Invoice' => fn ($p) => $p->order?->invoice ? new \Illuminate\Support\HtmlString('<a class="text-brand-700 hover:underline" href="'.e(route('billing.invoice.pdf', $p->order->invoice)).'">'.e($p->order->invoice->number).'</a>') : '—',
    '' => fn ($p) => $p->package?->is_active && $p->package->price > 0 ? new \Illuminate\Support\HtmlString('<a class="font-semibold text-brand-700 hover:underline" href="'.e(route('checkout', ['whatsapp_package' => $p->whatsapp_package_id])).'">Renew</a>') : '',
], 'link' => fn ($p) => $p->order_id ? route('orders.show', $p->order_id) : null, 'empty' => 'No WhatsApp packages purchased yet.'])
