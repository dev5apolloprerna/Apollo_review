<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class CompanyTaxProfile extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['einvoicing_applicable' => 'boolean', 'is_production_ready' => 'boolean', 'effective_from' => 'date'];
}
