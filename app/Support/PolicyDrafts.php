<?php

namespace App\Support;

use App\Models\Page;

/**
 * Ready-written policy texts (resources/policies/<slug>.html). Admin loads one into the policy editor, reads it,
 * and publishes it as a new version. Company details come from Admin → Website CMS → Site identity & footer;
 * anything not filled in there shows as [ADD …] and blocks publishing.
 */
class PolicyDrafts
{
    public const MARKER = '[ADD ';

    public static function exists(string $slug): bool
    {
        return preg_match('/^[a-z0-9-]+$/', $slug) === 1 && is_file(resource_path("policies/{$slug}.html"));
    }

    /** Ready to publish as it is: details that are not filled in are left out, or replaced by a link to the Contact page. */
    public static function renderForPublishing(string $slug): string
    {
        $contact = '<a href="/contact">Contact us page</a>';

        return strtr(self::render($slug), [
            'email us at <a href="mailto:[ADD SUPPORT EMAIL]">[ADD SUPPORT EMAIL]</a>' => 'write to us through our '.$contact,
            'by emailing <a href="mailto:[ADD SUPPORT EMAIL]">[ADD SUPPORT EMAIL]</a>' => 'through our '.$contact,
            'Email: <a href="mailto:[ADD SUPPORT EMAIL]">[ADD SUPPORT EMAIL]</a>' => 'Contact: '.$contact,
            '<a href="mailto:[ADD SUPPORT EMAIL]">[ADD SUPPORT EMAIL]</a>' => $contact,
            ', email [ADD SUPPORT EMAIL]' => ', use our '.$contact,
            'Email: [ADD SUPPORT EMAIL]' => 'Contact: '.$contact,
            '[ADD SUPPORT EMAIL]' => $contact,
            '<br>Phone: [ADD SUPPORT PHONE]' => '',
            '[ADD FULL POSTAL ADDRESS]' => 'Gujarat, India',
            '[ADD COMPANY NAME]' => 'Apollo Infotech',
        ]);
    }

    /**
     * The draft as stored for publishing from 21 Dec 2026: with {{placeholders}} that App\Support\PolicyContent fills in
     * every time the page is shown (dynamic company / contact details and settings).
     */
    public static function template(string $slug): string
    {
        return (string) file_get_contents(resource_path("policies/{$slug}.html"));
    }

    public static function render(string $slug): string
    {
        $site = Page::where('key', 'site')->first()?->content ?? [];
        // Seeded defaults are not real contact details.
        $value = fn (string $key, string $label, array $placeholders = []) => filled($site[$key] ?? null) && ! in_array($site[$key], $placeholders, true)
            ? e($site[$key]) : self::MARKER.$label.']';

        return strtr((string) file_get_contents(resource_path("policies/{$slug}.html")), [
            '{{company}}' => $value('company', 'COMPANY NAME'),
            '{{address}}' => $value('address', 'FULL POSTAL ADDRESS', ['Gujarat, India']),
            '{{email}}' => $value('support_email', 'SUPPORT EMAIL', ['support@example.com']),
            '{{phone}}' => $value('support_phone', 'SUPPORT PHONE'),
            '{{product}}' => Brand::NAME,
            '{{website}}' => e(rtrim(config('app.url'), '/')),
            '{{trial_days}}' => (string) setting('trial.days', 7),
        ]);
    }
}
