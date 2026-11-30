<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BusinessApiKey extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token_hash'];

    protected $casts = ['last_used_at' => 'datetime', 'revoked_at' => 'datetime'];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Creates a key and returns [model, plain key]. The plain key is shown once and never stored. */
    public static function issue(BusinessAccount $account, string $name, ?User $by = null): array
    {
        $plain = 'ar_live_'.Str::random(40);
        $key = static::create([
            'business_account_id' => $account->id, 'created_by' => $by?->id, 'name' => $name,
            'prefix' => substr($plain, 0, 12), 'token_hash' => hash('sha256', $plain),
        ]);

        return [$key, $plain];
    }

    public static function findActive(string $plain): ?self
    {
        return static::where('token_hash', hash('sha256', $plain))->whereNull('revoked_at')->first();
    }
}
