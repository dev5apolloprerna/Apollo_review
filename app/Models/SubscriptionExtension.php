<?php

namespace App\Models;

use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;

class SubscriptionExtension extends Model
{
    use Immutable;

    protected $guarded = ['id'];

    protected $casts = ['previous_expires_at' => 'datetime', 'new_expires_at' => 'datetime'];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
