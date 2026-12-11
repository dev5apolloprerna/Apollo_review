<?php

namespace App\Notifications;

use App\Support\Brand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Queued: delivered by the queue worker that the scheduler now starts every minute (routes/console.php). */
class TemplateNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $subject,
        public string $body,
        public array $channels,
        public ?string $actionUrl = null,
        public array $attachments = [],
    ) {}

    public function via($notifiable): array
    {
        return array_values(array_intersect($this->channels, ['mail', 'database']));
    }

    public function toMail($notifiable): MailMessage
    {
        $m = (new MailMessage)->from(config('mail.from.address'), Brand::NAME)->subject($this->subject)->salutation('Regards, Team '.Brand::NAME);
        foreach (preg_split('/\R{2,}/', trim($this->body)) as $para) {
            $m->line($para);
        }
        if ($this->actionUrl) {
            $m->action('Open '.Brand::NAME, $this->actionUrl);
        }
        foreach ($this->attachments as $a) {
            $m->attachData($a['data'], $a['name'], ['mime' => $a['mime'] ?? 'application/pdf']);
        }

        return $m;
    }

    public function toArray($notifiable): array
    {
        return ['subject' => $this->subject, 'body' => $this->body, 'url' => $this->actionUrl];
    }
}
