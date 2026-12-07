<?php

namespace App\Services;

use App\DTOs\BookData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Live streaming Indonesian public-domain & open-access books from
 * Internet Archive (in-site flipbook) and Wikisource Bahasa Indonesia (in-site text reader).
 * Never stores external book files on local disk.
 */
class IndonesianBookService
{
    private const ARCHIVE_SEARCH = 'https://archive.org/advancedsearch.php';
    private const WIKISOURCE_API = 'https://id.wikisource.org/w/api.php';

    /** Wikimedia requires a descriptive app User-Agent (blocks generic browser UAs). */
    private function wikimediaHttpOptions(): array
    {
        $options = BookApi::httpOptions();
        $options['headers']['User-Agent'] = 'RakBuku/1.0 (https://rakbuku.test; digital-library)';

        return $options;
    }

    /** Featured Bahasa Indonesia books ready to read directly inside RakBuku. */
    public function featured(int $count = 10): array
    {
        $key = 'idbooks:featured:'.$count;
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return array_map(fn (array $item) => BookData::fromArray($item), $cached);
        }

        $items = $this->searchArchive('sastra OR cerita OR sejarah OR novel OR hikayat', 1, $count)['items'];

        if (empty($items)) {
            $items = self::wikisourceClassics();
        }

        $slice = array_slice($items, 0, $count);
        if (! empty($slice)) {
            Cache::put($key, array_map(fn (BookData $b) => $b->toArray(), $slice), BookApi::cacheTtl());
        }

        return $slice;
    }

    /** Search Indonesian books across Internet Archive and Wikisource Indonesia. */
    public function search(string $query, int $page = 1, int $perPage = 12): array
    {
        $page = max(1, min($page, 30));
        $key = 'idbooks:search:'.md5($query).'.'.$page;
        $cached = Cache::get($key);

        if (is_array($cached) && isset($cached['items'])) {
            return [
                'items' => array_map(fn (array $item) => BookData::fromArray($item), $cached['items']),
                'total' => $cached['total'],
                'failed' => (bool) $cached['failed'],
            ];
        }

        $wiki = $page === 1 ? $this->searchWikisource($query, 4) : ['items' => [], 'total' => 0, 'failed' => false];
        $archive = $this->searchArchive($query, $page, $perPage);

        $items = [...$wiki['items'], ...$archive['items']];
        $failed = $wiki['failed'] && $archive['failed'];
        $total = ($wiki['total'] ?? 0) + ($archive['total'] ?? 0);

        if (! $failed) {
            Cache::put($key, [
                'items' => array_map(fn (BookData $b) => $b->toArray(), $items),
                'total' => $total,
                'failed' => false,
            ], BookApi::cacheTtl());
        }

        return [
            'items' => $items,
            'total' => $total,
            'failed' => $failed,
        ];
    }

    /** Search Internet Archive Indonesian public texts (playable via in-site flipbook). */
    public function searchArchive(string $query, int $page = 1, int $perPage = 12): array
    {
        $clean = trim(preg_replace('/[^\p{L}\p{N}\s\-]/u', ' ', $query));
        $q = 'mediatype:texts AND language:(Indonesian OR ind) AND NOT access-restricted-item:true';
        if ($clean !== '') {
            $q .= " AND ({$clean})";
        }

        try {
            $response = Http::withOptions(BookApi::httpOptions())
                ->timeout(min(BookApi::timeout(), 5))
                ->get(self::ARCHIVE_SEARCH, [
                    'q' => $q,
                    'fl' => ['identifier', 'title', 'creator', 'description', 'year', 'subject'],
                    'sort' => ['downloads desc'],
                    'rows' => $perPage,
                    'page' => $page,
                    'output' => 'json',
                ]);

            if ($response->successful()) {
                $docs = $response->json('response.docs') ?? [];
                $items = [];

                foreach ($docs as $doc) {
                    $id = $doc['identifier'] ?? null;
                    $title = $doc['title'] ?? null;
                    if (! $id || ! $title) {
                        continue;
                    }

                    $authors = [];
                    if (isset($doc['creator'])) {
                        $authors = is_array($doc['creator']) ? $doc['creator'] : [(string) $doc['creator']];
                    }

                    $desc = $doc['description'] ?? null;
                    if (is_array($desc)) {
                        $desc = implode("\n", array_filter($desc, 'is_string'));
                    }

                    $subjects = $doc['subject'] ?? [];
                    if (is_string($subjects)) {
                        $subjects = [$subjects];
                    }

                    $book = new BookData(
                        source: 'archive',
                        externalId: (string) $id,
                        title: is_array($title) ? (string) ($title[0] ?? 'Tanpa Judul') : (string) $title,
                        authors: $authors ?: ['Arsip Publik Indonesia'],
                        description: is_string($desc) ? strip_tags($desc) : null,
                        coverUrl: "https://archive.org/services/img/{$id}",
                        publisher: 'Internet Archive (Indonesia)',
                        publishedDate: isset($doc['year']) ? (string) $doc['year'] : null,
                        categories: is_array($subjects) ? array_slice($subjects, 0, 5) : [],
                        language: 'id',
                        previewLink: "https://archive.org/details/{$id}",
                        webReaderLink: "https://archive.org/embed/{$id}",
                        availability: 'read_now',
                    );

                    // Warm-cache individual book metadata so clicking detail/reader is instant
                    Cache::put('archive:book:'.$id, $book->toArray(), BookApi::cacheTtl());
                    $items[] = $book;
                }

                return [
                    'items' => $items,
                    'total' => (int) ($response->json('response.numFound') ?? count($items)),
                    'failed' => false,
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return ['items' => [], 'total' => 0, 'failed' => true];
    }

    /** Lookup a single Internet Archive book by identifier. */
    public function findArchive(string $identifier, ?bool &$providerFailed = null): ?BookData
    {
        $providerFailed = false;
        if (! preg_match('/^[A-Za-z0-9._\-]+$/', $identifier)) {
            return null;
        }

        $key = 'archive:book:'.$identifier;
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return BookData::fromArray($cached);
        }

        try {
            $response = Http::withOptions(BookApi::httpOptions())
                ->timeout(3)
                ->get("https://archive.org/metadata/{$identifier}");

            if ($response->successful()) {
                $meta = $response->json('metadata') ?? [];
                if (empty($meta['title'])) {
                    return null;
                }

                $authors = isset($meta['creator'])
                    ? (is_array($meta['creator']) ? $meta['creator'] : [(string) $meta['creator']])
                    : ['Internet Archive'];

                $desc = $meta['description'] ?? null;
                if (is_array($desc)) {
                    $desc = implode("\n", array_filter($desc, 'is_string'));
                }

                $subjects = $meta['subject'] ?? [];
                if (is_string($subjects)) {
                    $subjects = [$subjects];
                }

                $book = new BookData(
                    source: 'archive',
                    externalId: $identifier,
                    title: is_array($meta['title']) ? (string) $meta['title'][0] : (string) $meta['title'],
                    authors: $authors,
                    description: is_string($desc) ? strip_tags($desc) : null,
                    coverUrl: "https://archive.org/services/img/{$identifier}",
                    publisher: is_string($meta['publisher'] ?? null) ? $meta['publisher'] : 'Internet Archive',
                    publishedDate: isset($meta['date']) ? (string) $meta['date'] : (isset($meta['year']) ? (string) $meta['year'] : null),
                    categories: is_array($subjects) ? array_slice($subjects, 0, 6) : [],
                    language: is_string($meta['language'] ?? null) ? $meta['language'] : 'id',
                    previewLink: "https://archive.org/details/{$identifier}",
                    webReaderLink: "https://archive.org/embed/{$identifier}",
                    availability: 'read_now',
                );

                Cache::put($key, $book->toArray(), BookApi::cacheTtl());

                return $book;
            }

            if ($response->status() !== 404) {
                $providerFailed = true;
            }
        } catch (\Throwable $e) {
            report($e);
            $providerFailed = true;
        }

        return null;
    }

    /** Search Indonesian public-domain literary texts on Wikisource Indonesia. */
    public function searchWikisource(string $query, int $limit = 6): array
    {
        try {
            $response = Http::withOptions($this->wikimediaHttpOptions())
                ->timeout(min(BookApi::timeout(), 5))
                ->get(self::WIKISOURCE_API, [
                    'action' => 'query',
                    'list' => 'search',
                    'srsearch' => $query,
                    'srnamespace' => 0,
                    'srlimit' => $limit,
                    'format' => 'json',
                ]);

            if ($response->successful()) {
                $hits = $response->json('query.search') ?? [];
                $items = [];

                foreach ($hits as $hit) {
                    $pageId = (string) ($hit['pageid'] ?? '');
                    $title = (string) ($hit['title'] ?? '');
                    if (! $pageId || ! $title || str_contains($title, '/')) {
                        continue;
                    }

                    $snippet = strip_tags((string) ($hit['snippet'] ?? ''));

                    $items[] = new BookData(
                        source: 'wikisource',
                        externalId: $pageId,
                        title: $title,
                        authors: ['Wikisource Indonesia'],
                        description: $snippet ? html_entity_decode($snippet, ENT_QUOTES, 'UTF-8').'...' : 'Naskah domain publik berbahasa Indonesia dari Wikisource.',
                        publisher: 'Wikisource Bahasa Indonesia',
                        categories: ['Nusantara', 'Domain Publik'],
                        language: 'id',
                        previewLink: 'https://id.wikisource.org/?curid='.$pageId,
                        availability: 'read_now',
                    );
                }

                return [
                    'items' => $items,
                    'total' => (int) ($response->json('query.searchinfo.totalhits') ?? count($items)),
                    'failed' => false,
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return ['items' => [], 'total' => 0, 'failed' => true];
    }

    /** Fetch single Wikisource Indonesia book metadata. */
    public function findWikisource(string $pageId): ?BookData
    {
        if (! ctype_digit($pageId)) {
            return null;
        }

        $key = 'wikisource:book:'.$pageId;
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return BookData::fromArray($cached);
        }

        $data = $this->fetchWikisourcePage($pageId);
        if (! $data) {
            return null;
        }

        $excerpt = mb_substr(trim($data['extract']), 0, 320);

        $book = new BookData(
            source: 'wikisource',
            externalId: $pageId,
            title: $data['title'],
            authors: ['Wikisource Indonesia'],
            description: $excerpt !== '' ? $excerpt.'...' : 'Naskah domain publik berbahasa Indonesia.',
            publisher: 'Wikisource Bahasa Indonesia',
            categories: ['Sastra Nusantara', 'Domain Publik'],
            language: 'id',
            previewLink: 'https://id.wikisource.org/?curid='.$pageId,
            availability: trim($data['extract']) !== '' ? 'read_now' : 'external',
        );

        Cache::put($key, $book->toArray(), BookApi::cacheTtl());

        return $book;
    }

    /** Stream live plain text for a Wikisource Indonesia page (cached temporarily, never saved to disk). */
    public function fetchWikisourceText(string $pageId): ?string
    {
        if (! ctype_digit($pageId)) {
            return null;
        }

        $key = 'wikisource:text:'.$pageId;
        $cached = Cache::get($key);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $data = $this->fetchWikisourcePage($pageId);
        if (! $data || trim($data['extract']) === '') {
            return null;
        }

        $text = trim($data['extract']);
        Cache::put($key, $text, 60 * 60 * 6);

        return $text;
    }

    private function fetchWikisourcePage(string $pageId): ?array
    {
        try {
            // Prefer action=parse because Wikisource transcluded books return empty on prop=extracts
            $parse = Http::withOptions($this->wikimediaHttpOptions())
                ->timeout(min(BookApi::timeout(), 6))
                ->get(self::WIKISOURCE_API, [
                    'action' => 'parse',
                    'pageid' => $pageId,
                    'prop' => 'text',
                    'format' => 'json',
                ]);

            if ($parse->successful()) {
                $parsed = $parse->json('parse');
                if (is_array($parsed) && isset($parsed['title'])) {
                    $html = (string) ($parsed['text']['*'] ?? '');
                    $cleanText = $this->htmlToCleanText($html);
                    if ($cleanText !== '') {
                        return [
                            'title' => (string) $parsed['title'],
                            'extract' => $cleanText,
                        ];
                    }
                }

                // Fallback to query.pages structure (also keeps unit-test mocks compatible)
                $page = $parse->json("query.pages.{$pageId}");
                if (is_array($page) && ! isset($page['missing']) && isset($page['title'])) {
                    return [
                        'title' => (string) $page['title'],
                        'extract' => (string) ($page['extract'] ?? ''),
                    ];
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return null;
    }

    /** Convert Wikisource parsed HTML into clean reader paragraphs, stripping nav chrome. */
    private function htmlToCleanText(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $xpath = new \DOMXPath($dom);
        $removeQueries = [
            '//style',
            '//script',
            '//*[contains(concat(" ", normalize-space(@class), " "), " ws-noexport ")]',
            '//*[contains(concat(" ", normalize-space(@class), " "), " noprint ")]',
            '//*[contains(concat(" ", normalize-space(@class), " "), " mw-editsection ")]',
            '//*[contains(concat(" ", normalize-space(@class), " "), " navbox ")]',
            '//table',
        ];

        foreach ($removeQueries as $query) {
            $nodes = $xpath->query($query);
            if ($nodes) {
                foreach ($nodes as $node) {
                    $node->parentNode?->removeChild($node);
                }
            }
        }

        $bodyHtml = $dom->saveHTML() ?: $html;
        $bodyHtml = preg_replace('/<(?:\/p|\/div|\/h[1-6]|\/li|br\s*\/?)>/i', "\n\n", $bodyHtml);
        $plain = html_entity_decode(strip_tags((string) $bodyHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plain = preg_replace("/[ \t]+/", ' ', $plain);
        $plain = preg_replace("/(\r?\n){3,}/", "\n\n", (string) $plain);

        return trim((string) $plain);
    }

    /** Lightweight fallback references to real Wikisource Indonesia works (all texts stream live on demand). */
    public static function wikisourceClassics(): array
    {
        $entries = [
            ['id' => '30069', 'title' => 'Habis Gelap Terbitlah Terang', 'author' => 'R. A. Kartini'],
            ['id' => '71119', 'title' => 'Hikayat Bayan Budiman', 'author' => 'Sastra Melayu Klasik'],
            ['id' => '13352', 'title' => 'Hikayat Sri Rama', 'author' => 'Sastra Melayu Klasik'],
        ];

        return array_map(fn (array $e) => new BookData(
            source: 'wikisource',
            externalId: $e['id'],
            title: $e['title'],
            authors: [$e['author']],
            publisher: 'Wikisource Bahasa Indonesia',
            categories: ['Sastra Nusantara', 'Domain Publik'],
            language: 'id',
            previewLink: 'https://id.wikisource.org/?curid='.$e['id'],
            availability: 'read_now',
        ), $entries);
    }
}
