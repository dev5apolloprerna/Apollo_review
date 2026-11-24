@php
    $s = (string) $status;
    $cls = match (true) {
        in_array($s, ['active', 'trial', 'paid', 'fulfilled', 'issued', 'captured', 'available', 'delivered', 'reconciled', 'processed', 'published', 'confirmed', 'approved'], true) => 'badge-green',
        in_array($s, ['pending', 'pending_payment', 'pending_approval', 'grace_period', 'requested', 'processing', 'on_hold', 'draft', 'payout_requested', 'printing', 'dispatched', 'under_review', 'partially_refunded', 'partially_credited', 'scheduled'], true) => 'badge-amber',
        in_array($s, ['expired', 'failed', 'suspended', 'rejected', 'cancelled', 'reversed', 'refunded', 'discrepancy', 'payment_failed', 'terminated', 'fully_credited'], true) => 'badge-red',
        default => 'badge-gray',
    };
@endphp
<span class="{{ $cls }}">{{ label($s) }}</span>
