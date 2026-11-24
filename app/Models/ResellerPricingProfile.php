<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ResellerPricingProfile extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function prices()
    {
        return $this->hasMany(ResellerPlanPrice::class, 'reseller_pricing_profile_id');
    }
}
