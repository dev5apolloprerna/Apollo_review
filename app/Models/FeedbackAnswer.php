<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackAnswer extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['value' => 'array'];

    public function session()
    {
        return $this->belongsTo(FeedbackSession::class, 'feedback_session_id');
    }

    public function question()
    {
        return $this->belongsTo(Question::class, 'question_id');
    }
}
