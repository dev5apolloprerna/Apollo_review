<?php

namespace App\Models;

use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;

/** Ledger of WhatsApp message credits. Rows are only added, never changed. */
class WhatsappCreditTransaction extends Model
{
    use Immutable;

    public const TYPES = ['purchase' => 'Package purchased', 'usage' => 'Message sent', 'return' => 'Returned (not delivered)', 'refund' => 'Package refunded'];

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function purchase()
    {
        return $this->belongsTo(WhatsappPackagePurchase::class, 'whatsapp_package_purchase_id');
    }

    public function message()
    {
        return $this->belongsTo(WhatsappMessage::class, 'whatsapp_message_id');
    }
}
