<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GatewaySettlement extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['settlement_date' => 'date'];

    public function items()
    {
        return $this->hasMany(GatewaySettlementItem::class, 'gateway_settlement_id');
    }
}
