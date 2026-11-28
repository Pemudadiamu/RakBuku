<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Shared helpers for external book providers: timeouts, URL validation,
 * and boilerplate stripping for Gutenberg text files.
 */
class BookApi
{
    public static function timeout(): int
    {
        return (int) config('services.books.timeout', 10);
    }

    public static function cacheTtl(): int
    {
        return (int) config('services.books.cache_ttl', 1800);
    }

    /**
     * Guzzle options shared by all provider requests.
     *
     * HTTP/2 is explicitly disabled: PHP's OpenSSL handshake over h2 gets
     * silently tarpitted by some CDNs (Cloudflare/Gutendex), while HTTP/1.1
     * succeeds immediately. shortcut: applies globally; revisit if a provider
     * requires HTTP/2-only features.
     */
    public static function httpOptions(): array
    {
        // 'version' => '1.1' is translated by Guzzle to CURLOPT_HTTP_VERSION.
        // Do NOT pass raw curl constants here: Guzzle rejects them.
        return ['version' => '1.1'];
    }

    /**
     * Validate a provider-controlled URL against an allow-list of hosts.
     * Prevents SSRF and open redirects from API-supplied links.
     */
    public static function safeUrl(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $parts = parse_url($url);

        if (! $parts || ($parts['scheme'] ?? '') !== 'https') {
            return null;
        }

        $allowed = explode(',', (string) config('services.books.allowed_hosts'));

        if (! in_array(strtolower($parts['host'] ?? ''), $allowed, true)) {
            return null;
        }

        return $url;
    }

    /** Remove the Project Gutenberg header/footer boilerplate from a text file. */
    public static function stripGutenbergBoilerplate(string $text): string
    {
        $start = Str::of($text)->match('/\*\*\*\s*START OF (?:THE|THIS) PROJECT GUTENBERG EBOOK[^*]+\*\*\*■?/i');

        if ($start->isNotEmpty() && ($pos = mb_strpos($text, $start)) !== false) {
            $text = mb_substr($text, $pos + mb_strlen($start));
        } elseif (($pos = mb_strpos($text, '*** START OF')) !== false) {
            $text = mb_substr($text, $pos);
        }

        $end = mb_strpos($text, '*** END OF');

        if ($end !== false) {
            $text = mb_substr($text, 0, $end);
        }

        return trim($text);
    }
}
