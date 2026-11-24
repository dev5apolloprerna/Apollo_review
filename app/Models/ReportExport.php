<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportExport extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['filters' => 'array', 'expires_at' => 'datetime'];
}
