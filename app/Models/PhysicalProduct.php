<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class PhysicalProduct extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['images' => 'array', 'specifications' => 'array', 'is_available' => 'boolean', 'reseller_eligible' => 'boolean'];
}
