<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Login ID + temporary password for an Admin-created reseller.
 * Deliberately mail-only and NOT queued, so the plain password is never written to the
 * notifications table, the jobs table or the notification log. The reseller must change it on first login.
 */
class ResellerCredentials extends Notification
{
    use Queueable;

    public function __construct(private string $loginEmail, private string $temporaryPassword, private string $code) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your '.config('app.name').' partner account is ready')
            ->greeting('Hello '.($notifiable->name ?? '').',')
            ->line('Your reseller (partner) account has been created by our team.')
            ->line('**Login ID:** '.$this->loginEmail)
            ->line('**Temporary password:** '.$this->temporaryPassword)
            ->line('**Your reseller code:** '.$this->code)
            ->action('Sign in to the partner portal', route('reseller.login'))
            ->line('For your security you will be asked to set a new password the first time you sign in. Do not share this email.')
            ->line('If you did not expect this email, please contact '.config('mail.from.address').'.');
    }
}
