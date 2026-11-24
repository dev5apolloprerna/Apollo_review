<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['applicable_item_types' => 'array', 'applicable_plan_ids' => 'array', 'starts_at' => 'datetime', 'expires_at' => 'datetime', 'new_customers_only' => 'boolean', 'commission_eligible' => 'boolean', 'is_active' => 'boolean'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }
}
