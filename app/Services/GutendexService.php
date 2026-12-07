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
            $response = Http::withOptions(BookApi::httpOptions())->timeout(min(BookApi::timeout(), 5))
                ->get(config('services.books.gutendex_base').'/books/', ['page' => $page]);

            if ($response->successful()) {
                $data = $response->json();
                $items = array_map(
                    fn (array $book) => BookData::fromGutendex($book),
                    $data['results'] ?? []
                );

                foreach ($items as $item) {
                    Cache::put('gutendex:book:'.$item->externalId, $item->toArray(), BookApi::cacheTtl());
                }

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
            }

            return ['items' => [], 'total' => null, 'failed' => true];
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

        if (Cache::get('gutendex:search_down')) {
            return $this->fallbackPopular();
        }

        try {
            $response = Http::withOptions(BookApi::httpOptions())->timeout(min(BookApi::timeout(), 5))
                ->get(config('services.books.gutendex_base').'/books/', [
                    'search' => $query,
                    'page' => $page,
                ]);

            if ($response->successful()) {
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
            }

            if ($response->serverError()) {
                Cache::put('gutendex:search_down', true, 120);
            }

            return $this->fallbackPopular();
        } catch (\Throwable $e) {
            report($e);
            Cache::put('gutendex:search_down', true, 120);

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
            $response = Http::withOptions(BookApi::httpOptions())->timeout(min(BookApi::timeout(), 5))
                ->get(config('services.books.gutendex_base').'/books/', ['ids' => $id]);

            if ($response->successful()) {
                $data = $response->json() ?? [];
                $bookRaw = $data['results'][0] ?? (isset($data['id']) ? $data : null);

                if ($bookRaw) {
                    $book = BookData::fromGutendex($bookRaw);
                    Cache::put($key, $book->toArray(), BookApi::cacheTtl());

                    return $book;
                }

                // Empty search result from Gutendex
                return null;
            }

            if ($response->status() === 404) {
                $providerFailed = false;

                return null;
            }

            $providerFailed = true;
        } catch (\Throwable $e) {
            report($e);
            $providerFailed = true;
        }

        // If provider failed (e.g. 5xx or network timeout) and numeric ID,
        // check known classics catalog or synthesize BookData so reading is preserved.
        if ($providerFailed && is_numeric($id)) {
            foreach (self::classicsCatalog() as $b) {
                if ($b->externalId === (string) $id) {
                    return $b;
                }
            }

            return new BookData(
                source: 'gutendex',
                externalId: (string) $id,
                title: "Karya Klasik #{$id}",
                authors: ['Project Gutenberg'],
                coverUrl: "https://www.gutenberg.org/cache/epub/{$id}/pg{$id}.cover.medium.jpg",
                textUrl: "https://www.gutenberg.org/ebooks/{$id}.txt.utf-8",
                availability: 'read_now'
            );
        }

        return null;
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
     * Fallback to high-demand Project Gutenberg classics.
     */
    public function fallbackPopularClassics(int $page = 1): array
    {
        $all = self::classicsCatalog();
        $slice = array_slice($all, ($page - 1) * 20, 20);

        return [
            'items' => $slice,
            'total' => count($all),
            'failed' => false,
            'fallback' => true,
        ];
    }

    /**
     * Resilient in-memory catalog of high-demand Project Gutenberg classics.
     * All texts stream live from the official Gutenberg mirror on demand.
     */
    public static function classicsCatalog(): array
    {
        $books = [
            ['id' => 1342, 'title' => 'Pride and Prejudice', 'authors' => ['Austen, Jane']],
            ['id' => 84, 'title' => 'Frankenstein; Or, The Modern Prometheus', 'authors' => ['Shelley, Mary Wollstonecraft']],
            ['id' => 2701, 'title' => 'Moby Dick; Or, The Whale', 'authors' => ['Melville, Herman']],
            ['id' => 11, 'title' => "Alice's Adventures in Wonderland", 'authors' => ['Carroll, Lewis']],
            ['id' => 1661, 'title' => 'The Adventures of Sherlock Holmes', 'authors' => ['Doyle, Arthur Conan']],
            ['id' => 98, 'title' => 'A Tale of Two Cities', 'authors' => ['Dickens, Charles']],
            ['id' => 345, 'title' => 'Dracula', 'authors' => ['Stoker, Bram']],
            ['id' => 64317, 'title' => 'The Great Gatsby', 'authors' => ['Fitzgerald, F. Scott']],
            ['id' => 174, 'title' => 'The Picture of Dorian Gray', 'authors' => ['Wilde, Oscar']],
            ['id' => 2542, 'title' => "A Doll's House : a play", 'authors' => ['Ibsen, Henrik']],
            ['id' => 4300, 'title' => 'Ulysses', 'authors' => ['Joyce, James']],
            ['id' => 1260, 'title' => 'Jane Eyre: An Autobiography', 'authors' => ['Brontë, Charlotte']],
            ['id' => 74, 'title' => 'The Adventures of Tom Sawyer', 'authors' => ['Twain, Mark']],
            ['id' => 1232, 'title' => 'The Prince', 'authors' => ['Machiavelli, Niccolò']],
            ['id' => 28054, 'title' => 'The Brothers Karamazov', 'authors' => ['Dostoyevsky, Fyodor']],
            ['id' => 1400, 'title' => 'Great Expectations', 'authors' => ['Dickens, Charles']],
            ['id' => 46, 'title' => 'A Christmas Carol in Prose', 'authors' => ['Dickens, Charles']],
            ['id' => 76, 'title' => 'Adventures of Huckleberry Finn', 'authors' => ['Twain, Mark']],
            ['id' => 160, 'title' => 'The Awakening, and Selected Short Stories', 'authors' => ['Chopin, Kate']],
            ['id' => 3600, 'title' => 'Essays of Michel de Montaigne', 'authors' => ['Montaigne, Michel de']],
        ];

        return array_map(function ($b) {
            $id = (string) $b['id'];

            return new BookData(
                source: 'gutendex',
                externalId: $id,
                title: $b['title'],
                authors: $b['authors'],
                coverUrl: "https://www.gutenberg.org/cache/epub/{$id}/pg{$id}.cover.medium.jpg",
                textUrl: "https://www.gutenberg.org/ebooks/{$id}.txt.utf-8",
                availability: 'read_now'
            );
        }, $books);
    }

    /**
     * Fetch a Gutenberg plain-text book for the in-site reader.
     * Only https URLs on the allow-list are accepted.
     * Successful fetches are cached in temporary cache so the reader keeps working.
     */
    public function fetchText(string $url): ?string
    {
        $safeUrl = BookApi::safeUrl($url);

        if (! $safeUrl) {
            return null;
        }

        $key = 'guttext:'.hash('sha256', $safeUrl);
        $cached = Cache::get($key);
        if ($cached) {
            return $cached;
        }

        // Try Project Gutenberg mirror API first (since main host undergoes frequent 503 maintenance)
        if (preg_match('/(?:ebooks|files|epub)\/(\d+)/', $url, $matches)) {
            $mirrorText = $this->fetchFromMirror($matches[1]);
            if ($mirrorText !== null) {
                Cache::put($key, $mirrorText, 60 * 60 * 24);

                return $mirrorText;
            }
        }

        // Fallback to main host
        try {
            $response = Http::withOptions(BookApi::httpOptions())
                ->timeout(BookApi::timeout())->get($safeUrl);

            if ($response->successful()) {
                $text = BookApi::stripGutenbergBoilerplate((string) $response->body());

                if ($text !== '') {
                    Cache::put($key, $text, 60 * 60 * 24);

                    return $text;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return null;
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
            $candidate = BookApi::safeUrl($candidate);
            if (! $candidate) {
                continue;
            }

            $ch = curl_init($candidate);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 8);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36 RakBuku/1.0');
            $ca = resource_path('cacert.pem');
            if (file_exists($ca)) {
                curl_setopt($ch, CURLOPT_CAINFO, $ca);
            }

            $body = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code === 200 && is_string($body) && $body !== '') {
                $text = BookApi::stripGutenbergBoilerplate($body);
                if ($text !== '') {
                    return $text;
                }
            }
        }

        return null;
    }
}
