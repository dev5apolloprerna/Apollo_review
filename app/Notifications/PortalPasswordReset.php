<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Password reset that links back to the portal the account belongs to (customer / reseller / admin). */
class PortalPasswordReset extends Notification
{
    public function __construct(public string $token, public string $routeName) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = route($this->routeName, ['token' => $this->token, 'email' => $notifiable->email]);

        return (new MailMessage)
            ->subject('Reset your Apollo Review password')
            ->line('We received a request to reset your password.')
            ->action('Reset Password', $url)
            ->line('This link expires soon. If you did not request a reset, no action is needed.');
    }
}
