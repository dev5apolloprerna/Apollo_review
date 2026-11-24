<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ResellerPlanPrice extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date'];

    public function profile()
    {
        return $this->belongsTo(ResellerPricingProfile::class, 'reseller_pricing_profile_id');
    }
}
