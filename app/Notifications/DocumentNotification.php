<?php

namespace App\Notifications;

use App\Support\Brand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

/** Emails an issued document (tax invoice, credit note, receipt voucher) as a PDF attachment. */
class DocumentNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $title, public string $number, public string $path) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $disk = Storage::disk(config('apollo.documents_disk'));
        $m = (new MailMessage)->from(config('mail.from.address'), Brand::NAME)->subject("{$this->title} {$this->number} — ".Brand::NAME)
            ->line("Please find attached your {$this->title} {$this->number}.")
            ->line('You can also download it anytime from Billing & Invoices in your dashboard.')
            ->salutation('Regards, Team '.Brand::NAME);
        if ($disk->exists($this->path)) {
            $m->attachData($disk->get($this->path), str_replace('/', '-', $this->number).'.pdf', ['mime' => 'application/pdf']);
        }

        return $m;
    }
}
