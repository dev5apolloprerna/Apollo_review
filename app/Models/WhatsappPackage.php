<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/** A WhatsApp message package Admin sells. Purchases copy name, messages and validity, so edits never change them. */
class WhatsappPackage extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $attributes = ['validity_days' => 365, 'is_active' => true, 'reseller_eligible' => true, 'sort_order' => 0];

    protected $casts = ['messages' => 'integer', 'price' => 'integer', 'validity_days' => 'integer', 'is_active' => 'boolean', 'reseller_eligible' => 'boolean'];

    public function purchases()
    {
        return $this->hasMany(WhatsappPackagePurchase::class);
    }

    public function scopeOnSale($q)
    {
        return $q->where('is_active', true)->where('price', '>', 0)->orderBy('sort_order')->orderBy('messages');
    }

    /** Bought, or in an order that may still be paid. */
    public function isOrdered(): bool
    {
        return OrderItem::where('item_type', 'whatsapp_package')->where('item_id', $this->id)->exists() || $this->purchases()->exists();
    }

    /** Validity 0 = the messages never expire (21 Dec 2026). */
    public function neverExpires(): bool
    {
        return (int) $this->validity_days <= 0;
    }

    /** "valid 365 days" / "no expiry" for screens and invoice lines. */
    public function validityLabel(): string
    {
        return $this->neverExpires() ? 'no expiry' : 'valid '.$this->validity_days.' days';
    }
}
