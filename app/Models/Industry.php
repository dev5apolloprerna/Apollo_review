<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Industry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['default_products' => 'array', 'default_services' => 'array', 'supported_languages' => 'array', 'is_active' => 'boolean'];

    public function templates()
    {
        return $this->hasMany(QuestionTemplate::class, 'industry_id');
    }
}
