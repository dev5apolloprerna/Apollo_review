<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionTemplate extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['questions' => 'array', 'is_active' => 'boolean'];

    public function industry()
    {
        return $this->belongsTo(Industry::class, 'industry_id');
    }
}
