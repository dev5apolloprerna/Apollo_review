<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['channels' => 'array', 'is_active' => 'boolean'];
}
