<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class AiModelRate extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['effective_from' => 'date'];
}
