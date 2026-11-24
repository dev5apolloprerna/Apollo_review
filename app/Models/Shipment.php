<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['dispatched_on' => 'date', 'estimated_delivery' => 'date', 'delivered_on' => 'date'];

    public function physicalOrder()
    {
        return $this->belongsTo(PhysicalOrder::class, 'physical_order_id');
    }
}
