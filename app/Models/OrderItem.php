<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['meta' => 'array', 'fulfilled_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    public function campaign()
    {
        return $this->belongsTo(ReviewCampaign::class, 'review_campaign_id');
    }
}
