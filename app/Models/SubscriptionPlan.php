<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['features' => 'array', 'auto_renew_eligible' => 'boolean', 'reseller_eligible' => 'boolean', 'is_featured' => 'boolean', 'is_active' => 'boolean', 'is_public' => 'boolean', 'price_includes_gst' => 'boolean', 'offer_starts_at' => 'datetime', 'offer_ends_at' => 'datetime'];
}
