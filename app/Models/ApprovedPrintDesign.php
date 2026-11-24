<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovedPrintDesign extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['snapshot' => 'array', 'approved_at' => 'datetime'];

    public function campaign()
    {
        return $this->belongsTo(ReviewCampaign::class, 'review_campaign_id');
    }
}
