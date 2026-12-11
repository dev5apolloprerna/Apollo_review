<?php

namespace App\Notifications;

use App\Support\Brand;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/**
 * Branded "verify your email" message for new business accounts.
 * NOT queued on purpose: it is handed to the mail server immediately during signup, so it never waits for a
 * queue worker. The link stays valid for 24 hours (Laravel's default is 60 minutes, which expired whenever the
 * mail server delivered late).
 */
class VerifyEmailAddress extends Notification
{
    public const VALID_HOURS = 24;

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHours(self::VALID_HOURS), [
            'id' => $notifiable->getKey(),
            'hash' => sha1($notifiable->getEmailForVerification()),
        ]);
    }

    public function toMail($notifiable): MailMessage
    {
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->from(config('mail.from.address'), Brand::NAME)
            ->subject('Verify Email Address For '.Brand::NAME)
            ->view(['emails.verify-email', 'emails.verify-email-text'], [
                'name' => $notifiable->name,
                'url' => $url,
                'hours' => self::VALID_HOURS,
            ]);
    }
}
