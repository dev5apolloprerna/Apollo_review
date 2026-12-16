<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A Google account a business has connected. Tokens are stored encrypted and never leave the server. */
class GoogleAccount extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['access_token', 'refresh_token'];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'token_expires_at' => 'datetime',
        'locations_synced_at' => 'datetime',
    ];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function locations()
    {
        return $this->hasMany(GoogleLocation::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasBusinessScope(): bool
    {
        return str_contains((string) $this->scopes, 'business.manage');
    }
}
