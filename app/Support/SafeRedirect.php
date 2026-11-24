<?php

namespace App\Support;

/**
 * Validates Google review destinations. Only HTTPS links on Google-owned review hosts are accepted,
 * so a compromised account cannot turn a printed QR into an open redirect to a phishing site.
 */
final class SafeRedirect
{
    private const ALLOWED_HOSTS = [
        'g.page', 'search.google.com', 'www.google.com', 'google.com', 'maps.google.com',
        'maps.app.goo.gl', 'goo.gl', 'business.google.com', 'www.google.co.in', 'google.co.in',
    ];

    public static function isAllowedGoogleReviewUrl(?string $url): bool
    {
        if (! $url || strlen($url) > 500 || preg_match('/[\s\x00-\x1F]/', $url)) {
            return false;
        }
        $p = parse_url($url);
        if (! $p || ($p['scheme'] ?? '') !== 'https' || empty($p['host']) || isset($p['user']) || isset($p['pass'])) {
            return false;
        }
        if (isset($p['port']) && (int) $p['port'] !== 443) {
            return false;
        }
        $host = strtolower($p['host']);

        return in_array($host, self::ALLOWED_HOSTS, true);
    }
}
