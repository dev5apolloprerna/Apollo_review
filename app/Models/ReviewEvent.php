<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['event_date' => 'date', 'created_at' => 'datetime'];

    public function campaign()
    {
        return $this->belongsTo(ReviewCampaign::class, 'review_campaign_id');
    }
}
