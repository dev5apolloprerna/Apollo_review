<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhysicalOrder extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['shipping_address' => 'array'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(PhysicalProduct::class, 'physical_product_id');
    }

    public function campaign()
    {
        return $this->belongsTo(ReviewCampaign::class, 'review_campaign_id');
    }

    public function design()
    {
        return $this->belongsTo(ApprovedPrintDesign::class, 'approved_print_design_id');
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class, 'physical_order_id');
    }
}
