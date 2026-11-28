<?php

namespace App\Services;

use App\DTOs\BookData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GutendexService
{
    /**
     * The default Gutendex listing (no query = most popular). This endpoint is
     * served from Gutendex's CDN cache and stays available even when the
     * search backend is down.
     */
    public function popular(int $page = 1): array
    {
        $page = max(1, min($page, 50));

        $key = 'gutendex:popular:'.$page;

        $cached = Cache::get($key);

        if (is_array($cached) && isset($cached['items'])) {
            return [
                'items' => array_map(fn (array $item) => BookData::fromArray($item), $cached['items']),
                'total' => $cached['total'],
                'failed' => (bool) $cached['failed'],
            ];
        }

        try {
            $response = Http::withOptions(BookApi::httpOptions())->timeout(BookApi::timeout())
                ->retry(1, 200)
                ->get(config('services.books.gutendex_base').'/books/', ['page' => $page]);

            if ($response->failed()) {
                return ['items' => [], 'total' => null, 'failed' => true];
            }

            $data = $response->json();
            $items = array_map(
                fn (array $book) => BookData::fromGutendex($book),
                $data['results'] ?? []
            );

            $result = [
                'items' => array_map(fn (BookData $item) => $item->toArray(), $items),
                'total' => isset($data['count']) ? (int) $data['count'] : null,
                'failed' => false,
            ];

            Cache::put($key, $result, BookApi::cacheTtl());

            return [
                'items' => $items,
                'total' => $result['total'],
                'failed' => false,
            ];
        } catch (\Throwable $e) {
            report($e);

            return ['items' => [], 'total' => null, 'failed' => true];
        }
    }

    /**
     * Search Project Gutenberg titles. Returns ['items' => BookData[], 'total' => ?int, 'failed' => bool].
     * If the search backend is unreachable, falls back to the popular listing
     * with 'fallback' => true so the UI can say so honestly.
     */
    public function search(string $query, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, min($page, 50));

        $key = 'gutendex:search:'.md5($query).'.'.$page;

        $cached = Cache::get($key);

        if (is_array($cached) && isset($cached['items'])) {
            return [
                'items' => array_map(fn (array $item) => BookData::fromArray($item), $cached['items']),
                'total' => $cached['total'],
                'failed' => (bool) $cached['failed'],
            ];
        }

        try {
            $response = Http::withOptions(BookApi::httpOptions())->timeout(BookApi::timeout())
                ->retry(1, 200)
                ->get(config('services.books.gutendex_base').'/books/', [
                    'search' => $query,
                    'page' => $page,
                ]);

            if ($response->failed()) {
                return $this->fallbackPopular(); // not cached: provider may recover
            }

            $data = $response->json();
            $items = array_map(
                fn (array $book) => BookData::fromGutendex($book),
                $data['results'] ?? []
            );

            $result = [
                'items' => array_map(
                    fn (BookData $item) => $item->toArray(),
                    $items
                ),
                'total' => isset($data['count']) ? (int) $data['count'] : null,
                'failed' => false,
            ];

            Cache::put($key, $result, BookApi::cacheTtl());

            return [
                'items' => $items,
                'total' => $result['total'],
                'failed' => false,
            ];
        } catch (\Throwable $e) {
            report($e);

            return $this->fallbackPopular();
        }
    }

    /**
     * @param null|bool $providerFailed set to true when the provider could not be
     *                                  contacted (as opposed to a genuine 404)
     */
    public function find(string $id, ?bool &$providerFailed = null): ?BookData
    {
        $providerFailed = false;
        $key = 'gutendex:book:'.$id;

        $cached = Cache::get($key);

        if (is_array($cached)) {
            return BookData::fromArray($cached);
        }

        try {
            $response = Http::withOptions(BookApi::httpOptions())->timeout(BookApi::timeout())
                ->retry(1, 200)
                ->get(config('services.books.gutendex_base').'/books/', ['ids' => $id]);

            if ($response->failed()) {
                $bundled = $this->findInBundled($id);
                if ($bundled) {
                    return $bundled;
                }

                // Only provider-side failures (5xx) are "down"; a 404 is a genuine miss.
                $providerFailed = $response->serverError();

                return null;
            }

            $data = $response->json() ?? [];
            // When querying /books/?ids={id}, results are returned under 'results' array
            $bookRaw = $data['results'][0] ?? (isset($data['id']) ? $data : null);

            if (! $bookRaw) {
                return $this->findInBundled($id);
            }

            $book = BookData::fromGutendex($bookRaw);

            Cache::put($key, $book->toArray(), BookApi::cacheTtl());

            return $book;
        } catch (\Throwable $e) {
            report($e);
            $providerFailed = true;

            return $this->findInBundled($id);
        }
    }

    public function findInBundled(string $id): ?BookData
    {
        $bundled = $this->bundledPopular()['items'] ?? [];
        foreach ($bundled as $b) {
            if ($b->externalId === (string) $id) {
                return $b;
            }
        }

        return null;
    }

    /**
     * Fallback to pre-bundled popular classics when external API is unreachable or rate-limited.
     */
    public function bundledPopular(): array
    {
        $file = resource_path('data/popular_books.json');
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            if (is_array($data) && ! empty($data)) {
                return [
                    'items' => array_map(fn (array $item) => BookData::fromArray($item), $data),
                    'total' => count($data),
                    'failed' => false,
                    'fallback' => true,
                ];
            }
        }

        return ['items' => [], 'total' => null, 'failed' => true];
    }

    /**
     * Popular listing used when the search backend is down.
     */
    private function fallbackPopular(): array
    {
        $popular = $this->popular();

        return [
            'items' => $popular['items'],
            'total' => $popular['total'],
            'failed' => $popular['failed'],
            'fallback' => true,
        ];
    }

    /**
     * Fetch a Gutenberg plain-text book for the in-site reader.
     * Only https URLs on the allow-list are accepted.
     * Successful fetches are cached so the reader keeps working
     * while the provider is down.
     */
    public function fetchText(string $url): ?string
    {
        $safeUrl = BookApi::safeUrl($url);

        if (! $safeUrl) {
            return null;
        }

        $key = 'guttext:'.hash('sha256', $safeUrl);

        try {
            $response = Http::withOptions(BookApi::httpOptions())
                ->timeout(15)->get($safeUrl);

            if ($response->successful()) {
                $text = BookApi::stripGutenbergBoilerplate((string) $response->body());

                if ($text !== '') {
                    Cache::put($key, $text, 60 * 60 * 24 * 7); // one week

                    return $text;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        // If main gutenberg.org host fails (e.g. server maintenance / 503),
        // fallback to official Project Gutenberg mirror (mirrorservice.org).
        if (preg_match('/(?:ebooks|files|epub)\/(\d+)/', $url, $matches)) {
            $mirrorText = $this->fetchFromMirror($matches[1]);
            if ($mirrorText !== null) {
                Cache::put($key, $mirrorText, 60 * 60 * 24 * 7);

                return $mirrorText;
            }
        }

        return Cache::get($key);
    }

    /**
     * Fetch plain text from official mirror (www.mirrorservice.org).
     */
    private function fetchFromMirror(string $id): ?string
    {
        $idStr = (string) $id;
        $len = strlen($idStr);
        $pathParts = [];
        for ($i = 0; $i < $len - 1; $i++) {
            $pathParts[] = $idStr[$i];
        }
        $prefix = ! empty($pathParts) ? implode('/', $pathParts).'/' : '';

        $candidates = [
            "https://www.mirrorservice.org/sites/ftp.ibiblio.org/pub/docs/books/gutenberg/{$prefix}{$idStr}/{$idStr}-0.txt",
            "https://www.mirrorservice.org/sites/ftp.ibiblio.org/pub/docs/books/gutenberg/{$prefix}{$idStr}/{$idStr}.txt",
            "https://www.mirrorservice.org/sites/ftp.ibiblio.org/pub/docs/books/gutenberg/{$prefix}{$idStr}/{$idStr}-8.txt",
        ];

        foreach ($candidates as $candidate) {
            try {
                $candidate = BookApi::safeUrl($candidate);
                if (! $candidate) {
                    continue;
                }

                $response = Http::withOptions(BookApi::httpOptions())
                    ->timeout(10)->get($candidate);

                if ($response->successful()) {
                    $text = BookApi::stripGutenbergBoilerplate((string) $response->body());
                    if ($text !== '') {
                        return $text;
                    }
                }
            } catch (\Throwable $e) {
                // try next candidate
            }
        }

        return null;
    }
}
