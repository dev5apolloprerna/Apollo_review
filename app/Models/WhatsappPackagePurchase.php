<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One paid package = one message balance with its own expiry, for exactly one business (business_account_id).
 * purchaser_type / purchaser_id say who paid. Only WhatsappCredits changes the counters.
 */
class WhatsappPackagePurchase extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['messages_total' => 'integer', 'messages_used' => 'integer', 'messages_reserved' => 'integer', 'starts_at' => 'datetime', 'expires_at' => 'datetime'];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function package()
    {
        return $this->belongsTo(WhatsappPackage::class, 'whatsapp_package_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }

    /** Paid for and not expired. May be used up. */
    public function scopeRunning(Builder $q): Builder
    {
        // expires_at empty = a package without expiry (validity 0).
        return $q->where('status', 'active')->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** What the business itself bought. Packages a reseller bought for it are never shown to the business. */
    public function scopeBoughtByCustomer(Builder $q): Builder
    {
        return $q->where('purchaser_type', 'customer');
    }

    /** What this reseller may see: its own purchases, plus the customer's own ones when the customer allows access. */
    public function scopeVisibleToReseller(Builder $q, Reseller $reseller, bool $customerAllows): Builder
    {
        return $q->where(fn ($w) => $w->where('reseller_id', $reseller->id)->when($customerAllows, fn ($c) => $c->orWhere('purchaser_type', 'customer')));
    }

    public function remaining(): int
    {
        return max(0, $this->messages_total - $this->messages_used - $this->messages_reserved);
    }

    public function displayStatus(): string
    {
        return match (true) {
            $this->status === 'revoked' => 'refunded',
            $this->expires_at?->isPast() === true => 'expired',
            $this->remaining() === 0 => 'used_up',
            default => 'active',
        };
    }

    /** "21 Dec 2027", or "No expiry" for a package without expiry. */
    public function expiryLabel(): string
    {
        return $this->expires_at ? $this->expires_at->format('d M Y') : 'No expiry';
    }
}
