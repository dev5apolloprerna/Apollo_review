<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessProfile extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class, 'business_account_id');
    }

    public function industry()
    {
        return $this->belongsTo(Industry::class, 'industry_id');
    }

    public function productsServices()
    {
        return $this->hasMany(ProductService::class, 'business_profile_id');
    }

    public function campaigns()
    {
        return $this->hasMany(ReviewCampaign::class, 'business_profile_id');
    }
}
