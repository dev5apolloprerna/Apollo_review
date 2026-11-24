<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMandate extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['next_billing_at' => 'datetime'];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }
}
