<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Login email + auto-generated temporary password for a customer created by a reseller.
 * Mail-only and NOT queued, so the plain password is never written to the notifications table, the jobs table
 * or the notification log. The customer must set their own password on first login.
 */
class CustomerCredentials extends Notification
{
    use Queueable;

    public function __construct(private string $loginEmail, private string $temporaryPassword, private string $partnerName) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your '.config('app.name').' account is ready')
            ->greeting('Hello '.($notifiable->name ?? '').',')
            ->line($this->partnerName.' has created your '.config('app.name').' account for '.($notifiable->businessAccount?->name ?? 'your business').'.')
            ->line('**Login email:** '.$this->loginEmail)
            ->line('**Temporary password:** '.$this->temporaryPassword)
            ->action('Sign in', route('login'))
            ->line('For your security you will be asked to set your own password the first time you sign in. Do not share this email.')
            ->line('If you did not expect this email, please contact '.config('mail.from.address').'.');
    }
}
