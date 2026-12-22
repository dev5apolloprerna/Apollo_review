<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\WhatsappClient;
use App\Models\WhatsappMessage;
use App\Support\Mobile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Meta calls this with delivery reports (sent, delivered, read, failed) and replies. STOP opts the client out. */
class WhatsappWebhookController extends Controller
{
    /** By Meta's id, or by our own reference when Meta accepted a message but its answer never reached us. */
    private function message(array $s): ?WhatsappMessage
    {
        if (empty($s['id'])) {
            return null;
        }
        if ($m = WhatsappMessage::where('wa_message_id', $s['id'])->first()) {
            return $m;
        }
        $m = empty($s['biz_opaque_callback_data']) ? null : WhatsappMessage::where('token', (string) $s['biz_opaque_callback_data'])->whereNull('wa_message_id')->first();
        if ($m && ($s['status'] ?? '') !== 'failed') {
            $m->markAccepted($s['id']);
        } elseif ($m) {
            $m->update(['wa_message_id' => $s['id']]);
        }

        return $m;
    }

    public function verify(Request $request)
    {
        $token = (string) config('whatsapp.meta.verify_token');
        abort_unless($token !== '' && $request->query('hub_mode') === 'subscribe' && hash_equals($token, (string) $request->query('hub_verify_token')), 403);

        return response((string) $request->query('hub_challenge'), 200, ['Content-Type' => 'text/plain']);
    }

    public function receive(Request $request)
    {
        $secret = (string) config('whatsapp.meta.app_secret');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        if ($secret === '' || ! hash_equals($expected, (string) $request->header('X-Hub-Signature-256'))) {
            Log::warning('WhatsApp delivery report refused: WHATSAPP_APP_SECRET is missing or does not belong to the Meta app that sent it.');
            abort(403);
        }

        foreach ((array) $request->json('entry') as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['statuses'] ?? [] as $s) {
                    $error = $s['errors'][0] ?? [];
                    $this->message($s)?->applyStatus((string) ($s['status'] ?? ''), isset($error['code']) ? (string) $error['code'] : null, $error['error_data']['details'] ?? $error['title'] ?? null);
                }
                foreach ($change['value']['messages'] ?? [] as $m) {
                    $text = mb_strtolower(trim($m['text']['body'] ?? $m['button']['text'] ?? ''));
                    if (in_array($text, ['stop', 'unsubscribe', 'stop promotions'], true)) {
                        // All businesses send from the same number, so STOP applies to every one of them.
                        // "from" is the full international number (e.g. 919876543210); clients are saved as country code + number.
                        if ($parts = Mobile::split($m['from'] ?? '')) {
                            WhatsappClient::where('country_code', $parts[0])->where('mobile', $parts[1])->whereNull('opted_out_at')->update(['opted_out_at' => now()]);
                        }
                    }
                }
            }
        }

        return response()->json(['ok' => true]);
    }
}
