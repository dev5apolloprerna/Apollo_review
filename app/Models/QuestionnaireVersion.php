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

    /** Template the questions were built from (null when written by AI or by hand). */
    public function template()
    {
        return $this->belongsTo(QuestionTemplate::class, 'question_template_id');
    }

    /** The default template was applied automatically and nobody has changed the questions since. */
    public function isAutoTemplate(): bool
    {
        return $this->template_mode === 'auto' && $this->question_template_id !== null;
    }
}
