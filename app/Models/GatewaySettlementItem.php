<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GatewaySettlementItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['matched' => 'boolean'];

    public function settlement()
    {
        return $this->belongsTo(GatewaySettlement::class, 'gateway_settlement_id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}
