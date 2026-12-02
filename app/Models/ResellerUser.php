<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Reseller staff login. Authenticates only on the "reseller" guard. */
class ResellerUser extends Authenticatable
{
    use Notifiable;

    protected $guarded = ['id', 'reseller_id', 'role', 'must_change_password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'must_change_password' => 'boolean', 'credentials_sent_at' => 'datetime'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\PortalPasswordReset($token, 'reseller.password.reset'));
    }
}
