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
        return (int) config('services.books.timeout', 5);
    }

    public static function cacheTtl(): int
    {
        return (int) config('services.books.cache_ttl', 1800);
    }

    /**
     * Guzzle options shared by all provider requests.
     */
    public static function httpOptions(): array
    {
        $options = [
            'version' => '1.1',
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36 RakBuku/1.0',
                'Accept' => 'application/json, text/plain, */*',
            ],
            'force_ip_resolve' => 'v4',
        ];

        $caBundle = resource_path('cacert.pem');
        if (file_exists($caBundle)) {
            $options['verify'] = $caBundle;
        }

        return $options;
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

        $allowed = array_unique(array_merge(
            array_map('trim', explode(',', (string) config('services.books.allowed_hosts'))),
            ['archive.org', 'id.wikisource.org']
        ));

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
