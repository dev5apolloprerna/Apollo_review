<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Business customer owner or customer staff. Authenticates only on the "web" guard. */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $guarded = ['id', 'role', 'business_account_id', 'email_verified_at', 'activation_token', 'must_change_password', 'credentials_sent_at'];

    protected $hidden = ['password', 'remember_token', 'activation_token'];

    protected $casts = [
        'password' => 'hashed',
        'email_verified_at' => 'datetime',
        'mobile_verified_at' => 'datetime',
        'activation_expires_at' => 'datetime',
        // Reseller-created customers: auto-generated password that must be changed on first login.
        'must_change_password' => 'boolean',
        'credentials_sent_at' => 'datetime',
    ];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\PortalPasswordReset($token, 'password.reset'));
    }
}
