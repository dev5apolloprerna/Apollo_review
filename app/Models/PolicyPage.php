<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PolicyPage extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_published' => 'boolean', 'show_in_footer' => 'boolean', 'require_customer_signup' => 'boolean',
        'require_reseller_signup' => 'boolean', 'require_checkout' => 'boolean',
    ];

    public function versions()
    {
        return $this->hasMany(PolicyVersion::class);
    }

    public function currentVersion()
    {
        return $this->belongsTo(PolicyVersion::class, 'current_version_id');
    }

    public static function requiredFor(string $context)
    {
        $col = match ($context) {
            'signup' => 'require_customer_signup',
            'reseller_signup' => 'require_reseller_signup',
            'checkout' => 'require_checkout',
        };

        return static::where('is_published', true)->where($col, true)->whereNotNull('current_version_id')->get();
    }
}
