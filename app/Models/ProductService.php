<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductService extends Model
{
    protected $table = 'business_products_services';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function profile()
    {
        return $this->belongsTo(BusinessProfile::class, 'business_profile_id');
    }
}
