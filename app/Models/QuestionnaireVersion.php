<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionnaireVersion extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['published_at' => 'datetime'];

    public function campaign()
    {
        return $this->belongsTo(ReviewCampaign::class, 'review_campaign_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class, 'questionnaire_version_id')->orderBy('sort_order');
    }
}
