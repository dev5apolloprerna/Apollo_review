<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['item_allocation' => 'array', 'revoke_entitlement' => 'boolean', 'processed_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}
