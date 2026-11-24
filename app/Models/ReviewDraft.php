<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewDraft extends Model
{
    protected $guarded = ['id'];

    public function session()
    {
        return $this->belongsTo(FeedbackSession::class, 'feedback_session_id');
    }
}
