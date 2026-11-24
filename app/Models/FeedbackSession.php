<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackSession extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime'];

    public function campaign()
    {
        return $this->belongsTo(ReviewCampaign::class, 'review_campaign_id');
    }

    public function version()
    {
        return $this->belongsTo(QuestionnaireVersion::class, 'questionnaire_version_id');
    }

    public function productService()
    {
        return $this->belongsTo(ProductService::class, 'business_products_service_id');
    }

    public function answers()
    {
        return $this->hasMany(FeedbackAnswer::class);
    }

    public function drafts()
    {
        return $this->hasMany(ReviewDraft::class);
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
