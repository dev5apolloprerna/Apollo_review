<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyAcceptance extends Model
{
    /** policy_acceptances records its own accepted_at; it has no created_at/updated_at columns. */
    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['accepted_at' => 'datetime'];

    public function policy()
    {
        return $this->belongsTo(PolicyPage::class, 'policy_page_id');
    }

    public function version()
    {
        return $this->belongsTo(PolicyVersion::class, 'policy_version_id');
    }
}
