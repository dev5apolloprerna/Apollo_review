<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class TaxCategory extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['is_inclusive' => 'boolean', 'is_active' => 'boolean', 'effective_from' => 'date', 'effective_to' => 'date'];
}
