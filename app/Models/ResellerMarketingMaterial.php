<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerMarketingMaterial extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean'];

    public function industry()
    {
        return $this->belongsTo(Industry::class, 'industry_id');
    }
}
