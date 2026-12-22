<?php

namespace App\Services\Whatsapp;

use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Meta WhatsApp Cloud API. The template's variables and button are read from Meta by its ID. All settings are in
 * config/whatsapp.php. If the template cannot be read, nothing is sent unless its button was confirmed there.
 */
class WhatsappCloud
{
    public function isConfigured(): bool
    {
        return filled(config('whatsapp.meta.access_token')) && filled(config('whatsapp.meta.phone_number_id')) && filled(config('whatsapp.templates.review_request.name'));
    }

    /** @return array{name:string,language:string,status:string,components:list<array>} */
    public function template(): array
    {
        if (! $this->isConfigured()) {
            throw new WhatsappException('WhatsApp is not connected. Add WHATSAPP_TOKEN and WHATSAPP_PHONE_NUMBER_ID in .env, then run: php artisan config:clear');
        }
        $id = (string) config('whatsapp.templates.review_request.id');
        $key = 'whatsapp.template.'.$id;
        if ($cached = Cache::get($key)) {
            return $cached;
        }
        if ($id === '') {
            return $this->configuredTemplate();
        }
        try {
            $template = $this->call('get', $id, ['fields' => 'name,language,status,category,components']);
        } catch (WhatsappException $e) {
            // Not allowed to read templates: send by name and language instead.
            if (in_array((int) $e->errorCode, [3, 10, 100], true) || ((int) $e->errorCode >= 200 && (int) $e->errorCode <= 299)) {
                return $this->configuredTemplate();
            }
            throw $e;
        }
        if (($template['status'] ?? '') !== 'APPROVED') {
            throw new WhatsappException('The WhatsApp template is not approved by Meta (status: '.($template['status'] ?? 'unknown').').');
        }
        Cache::put($key, $template, now()->addMinutes(10));

        return $template;
    }

    /** "Hii {name}!" header + dynamic "Share Your Review" button, as approved in Meta. */
    private function configuredTemplate(): array
    {
        if (! config('whatsapp.templates.review_request.button_confirmed')) {
            throw new WhatsappException('Not sent: the app cannot read the template from Meta, so it cannot check which website the button opens. Give the token the whatsapp_business_management permission, and check that WHATSAPP_TEMPLATE_ID belongs to the same WhatsApp account.');
        }

        return [
            'name' => config('whatsapp.templates.review_request.name'), 'language' => config('whatsapp.templates.review_request.language'), 'status' => 'UNCHECKED',
            'components' => [
                ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hii {{'.config('whatsapp.templates.review_request.header_variable').'}}!'],
                ['type' => 'BUTTONS', 'buttons' => [['type' => 'URL', 'text' => 'Share Your Review', 'url' => url('/').'/w/{{1}}']]],
            ],
        ];
    }

    /**
     * @param  array{customer_name:string,business_name:string,review_link:string}  $values
     * @param  string|null  $reference  our own id; Meta repeats it in every delivery report of this message
     * @return array{id:string,held:bool} WhatsApp message id, and whether Meta is holding the message back for a quality check
     */
    public function sendReviewRequest(string $mobile, array $values, ?string $reference = null, ?string $countryCode = null): array
    {
        $template = $this->template();
        $json = $this->call('post', config('whatsapp.meta.phone_number_id').'/messages', [
            'messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => self::international($mobile, $countryCode), 'type' => 'template',
            'template' => ['name' => $template['name'], 'language' => ['code' => $template['language']], 'components' => self::components($template, $values)],
        ] + ($reference ? ['biz_opaque_callback_data' => $reference] : []));

        return [
            'id' => $json['messages'][0]['id'] ?? throw new WhatsappException('Meta accepted the request but returned no message id.', null, true),
            'held' => in_array($json['messages'][0]['message_status'] ?? 'accepted', ['held_for_quality_assessment', 'paused'], true),
        ];
    }

    /**
     * 9876543210 → +919876543210 (country code chosen with the number; without one, WHATSAPP_DEFAULT_COUNTRY_CODE / 91).
     * Works the same for WhatsApp and WhatsApp Business recipients.
     */
    public static function international(string $mobile, ?string $countryCode = null): string
    {
        $cc = preg_replace('/\D+/', '', (string) ($countryCode ?: config('whatsapp.default_country_code', '91')));

        return '+'.$cc.$mobile;
    }

    /** Fill the template's own variables ({{1}} or {{customer_name}}) with the client, business and link. */
    public static function components(array $template, array $values): array
    {
        // A line break or a long run of spaces inside a variable makes Meta reject the message.
        $values = array_map(fn ($v) => trim(preg_replace('/\s+/u', ' ', $v)), $values);
        $aliases = ['client_name' => 'customer_name', 'name' => 'customer_name', 'link' => 'review_link', 'review_url' => 'review_link'];
        $numbered = array_keys($values); // {{1}}, {{2}}, {{3}} in the body: client, business, link
        $out = [];
        $hasLink = false;

        foreach ($template['components'] ?? [] as $c) {
            $type = strtoupper($c['type'] ?? '');
            if ($type === 'HEADER' && strtoupper($c['format'] ?? 'TEXT') !== 'TEXT') {
                throw new WhatsappException('The template has an image, video or document header, which is not supported. Use a text header.');
            }
            if (in_array($type, ['HEADER', 'BODY'], true)) {
                preg_match_all('/\{\{\s*(\w+)\s*\}\}/', $c['text'] ?? '', $m);
                $params = [];
                foreach (array_values(array_unique($m[1])) as $i => $var) {
                    $named = ! ctype_digit($var);
                    $field = $named ? ($aliases[$var] ?? $var) : ($numbered[$i] ?? null);
                    if ($field === null || ! isset($values[$field])) {
                        throw new WhatsappException("The template has a variable this app cannot fill: {{{$var}}}.");
                    }
                    $hasLink = $hasLink || $field === 'review_link';
                    $params[] = ['type' => 'text'] + ($named ? ['parameter_name' => $var] : []) + ['text' => $values[$field]];
                }
                if ($params) {
                    $out[] = ['type' => strtolower($type), 'parameters' => $params];
                }
                // The client's name is already in the header, so the body's {{1}} is the business.
                if ($type === 'HEADER' && $params && ctype_digit($m[1][0])) {
                    $numbered = array_slice($numbered, 1);
                }
            }
            if ($type === 'BUTTONS') {
                foreach ($c['buttons'] ?? [] as $index => $button) {
                    if (strtoupper($button['type'] ?? '') === 'URL' && str_contains($button['url'] ?? '', '{{')) {
                        $out[] = ['type' => 'button', 'sub_type' => 'url', 'index' => (string) $index,
                            'parameters' => [['type' => 'text', 'text' => self::buttonSuffix($button['url'], $values['review_link'])]]];
                        $hasLink = true;
                    }
                }
            }
        }
        if (! $hasLink) {
            throw new WhatsappException('The template\'s button opens one fixed link for everyone. In Meta, change the button URL type to Dynamic: '.url('/').'/w/{{1}}');
        }

        return $out;
    }

    /** Meta stores "https://site/w/{{1}}" and accepts only the part after the fixed address. */
    private static function buttonSuffix(string $buttonUrl, string $link): string
    {
        $split = fn (string $u) => preg_split('#/#', preg_replace('#^https?://(www\.)?#i', '', $u).'/', 2);
        [$host, $path] = $split(strstr($buttonUrl, '{{', true));
        [$linkHost, $linkPath] = $split($link);
        $path = rtrim($path, '/') === '' ? '' : rtrim($path, '/').'/';
        $linkPath = rtrim($linkPath, '/');
        if (strcasecmp($host, $linkHost) !== 0 || ! str_starts_with($linkPath, $path)) {
            throw new WhatsappException('The template button opens '.$buttonUrl.' but this site needs '.url('/').'/w/{{1}}. Change the button URL in Meta.');
        }

        return substr($linkPath, strlen($path));
    }

    /**
     * Meta's own view of whether this number may deliver messages (payment, restrictions, quality).
     *
     * @return array{number:?string,name:?string,quality:?string,status:string,problems:list<string>}
     */
    public function health(): array
    {
        $r = $this->call('get', (string) config('whatsapp.meta.phone_number_id'), ['fields' => 'display_phone_number,verified_name,quality_rating,health_status']);
        $names = ['PHONE_NUMBER' => 'Phone number', 'WABA' => 'WhatsApp account', 'BUSINESS' => 'Business', 'APP' => 'Meta app', 'MESSAGE_TEMPLATE' => 'Template'];
        $problems = [];
        foreach ($r['health_status']['entities'] ?? [] as $e) {
            $who = $names[$e['entity_type'] ?? ''] ?? ($e['entity_type'] ?? 'Account');
            foreach ($e['errors'] ?? [] as $error) {
                $problems[] = $who.': '.trim(($error['error_description'] ?? '').' '.($error['possible_solution'] ?? '')).(isset($error['error_code']) ? ' (code '.$error['error_code'].')' : '');
            }
            foreach ((array) ($e['additional_info'] ?? []) as $info) {
                $problems[] = $who.': '.(is_string($info) ? $info : json_encode($info));
            }
            if (($e['can_send_message'] ?? 'AVAILABLE') !== 'AVAILABLE' && empty($e['errors']) && empty($e['additional_info'])) {
                $problems[] = $who.': '.strtolower($e['can_send_message']);
            }
        }

        return ['number' => $r['display_phone_number'] ?? null, 'name' => $r['verified_name'] ?? null, 'quality' => $r['quality_rating'] ?? null,
            'status' => $r['health_status']['can_send_message'] ?? 'UNKNOWN', 'problems' => $problems];
    }

    private function call(string $method, string $path, array $data): array
    {
        $url = 'https://graph.facebook.com/'.config('whatsapp.meta.api_version').'/'.$path;
        try {
            $response = Http::withToken(config('whatsapp.meta.access_token'))->acceptJson()->connectTimeout(5)->timeout((int) config('whatsapp.meta.timeout', 20))->{$method}($url, $data);
        } catch (ConnectionException|TransferException $e) {
            // e.g. no internet, or "SSL certificate problem" on a local WAMP/XAMPP. The URL holds no token.
            // Not connected at all (DNS, refused, SSL) = surely not sent. A time-out after connecting = unknown.
            $neverSent = preg_match('/cURL error (5|6|7|35|51|58|60|77)\b|Connection tim(ed out|eout) after|Resolving timed out|Failed to connect/i', $e->getMessage());
            throw new WhatsappException('Could not reach Meta: '.mb_strimwidth(strtok($e->getMessage(), "\n"), 0, 300, '…'), null, $method === 'post' && ! $neverSent);
        }
        if ($response->failed()) {
            $e = $response->json('error') ?? [];
            $text = implode(' ', array_unique(array_filter([$e['message'] ?? null, $e['error_data']['details'] ?? null])));
            // A gateway error page (no error from Meta itself) does not say whether the message was accepted.
            throw new WhatsappException($text ?: 'WhatsApp returned HTTP '.$response->status(), isset($e['code']) ? (string) $e['code'] : null,
                $method === 'post' && $response->serverError() && ! isset($e['code']));
        }

        return $response->json() ?? [];
    }
}
