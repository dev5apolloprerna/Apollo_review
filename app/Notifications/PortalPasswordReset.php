<?php

namespace App\Notifications;

use App\Support\Brand;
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
            ->from(config('mail.from.address'), Brand::NAME)
            ->subject('Reset your '.Brand::NAME.' password')
            ->line('We received a request to reset your password.')
            ->action('Reset Password', $url)
            ->line('This link expires soon. If you did not request a reset, no action is needed.')
            ->salutation('Regards, Team '.Brand::NAME);
    }
}
