<?php

namespace App\Models;

use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;

class PolicyVersion extends Model
{
    use Immutable;

    protected $guarded = ['id'];

    protected $casts = ['effective_date' => 'date', 'requires_reacceptance' => 'boolean'];

    public function policy()
    {
        return $this->belongsTo(PolicyPage::class, 'policy_page_id');
    }
}
