<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiUsageReservation extends Model
{
    protected $guarded = ['id'];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }
}
