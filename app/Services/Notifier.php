<?php

namespace App\Services;

use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Notifications\TemplateNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * Sends Admin-editable template notifications (mail + in-app) through the queue.
 * A dedupe key makes every notification idempotent, so retried jobs/webhooks never double-notify.
 * If sending fails, the dedupe row is removed again so the notification can be retried later.
 *
 * NOTE: queued mail only leaves the server while a queue worker runs (php artisan queue:work).
 */
class Notifier
{
    public function send(string $templateKey, $notifiable, array $vars = [], ?string $dedupeKey = null): bool
    {
        if (! $notifiable) {
            return false;
        }
        $template = NotificationTemplate::where('key', $templateKey)->where('is_active', true)->first();
        if (! $template) {
            Log::warning("Notification template missing or inactive: {$templateKey}");

            return false;
        }
        $recipient = $notifiable->email ?? (string) $notifiable->getKey();
        $dedupeKey = substr($dedupeKey ?? $templateKey.':'.$recipient.':'.md5(json_encode($vars)), 0, 120);
        try {
            NotificationLog::create(['template_key' => $templateKey, 'dedupe_key' => $dedupeKey, 'recipient' => $recipient]);
        } catch (QueryException) {
            return false; // already sent
        }
        $vars += ['app_name' => config('app.name'), 'app_url' => config('app.url')];

        try {
            $notifiable->notify(new TemplateNotification(
                self::render($template->subject, $vars),
                self::render($template->body, $vars),
                $template->channels ?: ['mail', 'database'],
                $vars['action_url'] ?? null,
                dedupeKey: $dedupeKey,
            ));
        } catch (\Throwable $e) {
            // Sending/queueing failed right away (e.g. QUEUE_CONNECTION=sync and SMTP error):
            // forget the dedupe row so a later retry is not blocked as "already sent".
            NotificationLog::where('dedupe_key', $dedupeKey)->delete();
            report($e);

            return false;
        }

        return true;
    }

    /** {{ variable }} substitution; values are escaped when rendered in mail views. */
    public static function render(string $text, array $vars): string
    {
        return preg_replace_callback('/\{\{\s*([a-z0-9_\.]+)\s*\}\}/i', fn ($m) => (string) data_get($vars, $m[1], ''), $text);
    }
}
