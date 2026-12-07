<?php

namespace App\Services;

use App\DTOs\BookData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GoogleBooksService
{
    /**
     * Search the catalog. Returns ['items' => BookData[], 'total' => ?int, 'failed' => bool].
     */
    public function search(string $query, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, min($page, 50));

        $key = 'gbooks:search:'.md5($query).'.'.$page;

        $cached = Cache::get($key);

        if (is_array($cached) && isset($cached['items'])) {
            return [
                'items' => array_map(fn (array $item) => BookData::fromArray($item), $cached['items']),
                'total' => $cached['total'],
                'failed' => (bool) $cached['failed'],
            ];
        }

        if (Cache::get('gbooks:rate_limited')) {
            return $this->searchOpenLibrary($query, $page, $perPage, $key);
        }

        try {
            $params = [
                'q' => $query,
                'startIndex' => ($page - 1) * $perPage,
                'maxResults' => $perPage,
            ];

            if ($apiKey = config('services.books.google_key')) {
                $params['key'] = $apiKey;
            }

            $response = Http::withOptions(BookApi::httpOptions())->timeout(BookApi::timeout())
                ->get(config('services.books.google_base').'/volumes', $params);

            if ($response->successful()) {
                $data = $response->json();
                $items = array_map(
                    fn (array $item) => BookData::fromGoogle($item),
                    $data['items'] ?? []
                );

                $result = [
                    'items' => array_map(
                        fn (BookData $item) => $item->toArray(),
                        $items
                    ),
                    'total' => isset($data['totalItems']) ? (int) $data['totalItems'] : count($items),
                    'failed' => false,
                ];

                Cache::put($key, $result, BookApi::cacheTtl());

                return [
                    'items' => $items,
                    'total' => $result['total'],
                    'failed' => false,
                ];
            }

            // Fallback to Open Library when Google Books hits rate limit / quota exceeded (429)
            if ($response->status() === 429) {
                Cache::put('gbooks:rate_limited', true, 600);

                return $this->searchOpenLibrary($query, $page, $perPage, $key);
            }

            return ['items' => [], 'total' => null, 'failed' => true];
        } catch (\Throwable $e) {
            report($e);

            return ['items' => [], 'total' => null, 'failed' => true];
        }
    }

    /**
     * Search Open Library as a fallback provider when Google Books is unavailable.
     */
    private function searchOpenLibrary(string $query, int $page = 1, int $perPage = 20, ?string $cacheKey = null): array
    {
        $cleanQuery = trim(str_ireplace(['subject:', 'inauthor:', 'intitle:'], '', $query));
        if ($cleanQuery === '') {
            $cleanQuery = 'classic literature';
        }

        try {
            $response = Http::withOptions(BookApi::httpOptions())->timeout(BookApi::timeout())
                ->get('https://openlibrary.org/search.json', [
                    'q' => $cleanQuery,
                    'limit' => $perPage,
                    'page' => $page,
                    'fields' => 'key,title,author_name,cover_i,first_sentence,ebook_access,ia,id_project_gutenberg',
                ]);

            if ($response->successful()) {
                $docs = $response->json('docs') ?? [];
                $items = [];

                foreach ($docs as $doc) {
                    $workKey = str_replace('/works/', '', $doc['key'] ?? '');
                    if (! $workKey) {
                        continue;
                    }

                    $coverId = $doc['cover_i'] ?? null;
                    $coverUrl = $coverId
                        ? "https://covers.openlibrary.org/b/id/{$coverId}-M.jpg"
                        : null;
                    $title = $doc['title'] ?? 'Tanpa Judul';
                    $authors = $doc['author_name'] ?? ['Penulis'];
                    $desc = isset($doc['first_sentence'][0]) ? (string) $doc['first_sentence'][0] : null;

                    // Upgrade to full-text Gutenberg book when Open Library provides a Gutenberg ID
                    $gutIds = $doc['id_project_gutenberg'] ?? [];
                    $firstGutId = is_array($gutIds) ? ($gutIds[0] ?? null) : null;
                    if ($firstGutId && ctype_digit((string) $firstGutId)) {
                        $items[] = new BookData(
                            source: 'gutendex',
                            externalId: (string) $firstGutId,
                            title: $title,
                            authors: $authors,
                            coverUrl: $coverUrl ?: "https://www.gutenberg.org/cache/epub/{$firstGutId}/pg{$firstGutId}.cover.medium.jpg",
                            description: $desc,
                            publisher: 'Project Gutenberg',
                            textUrl: "https://www.gutenberg.org/ebooks/{$firstGutId}.txt.utf-8",
                            availability: 'read_now',
                        );
                        continue;
                    }

                    // Upgrade to in-site Internet Archive flipbook when publicly readable
                    $iaList = $doc['ia'] ?? [];
                    $firstIa = is_array($iaList) ? ($iaList[0] ?? null) : null;
                    if (($doc['ebook_access'] ?? '') === 'public' && is_string($firstIa) && $firstIa !== '') {
                        $items[] = new BookData(
                            source: 'archive',
                            externalId: $firstIa,
                            title: $title,
                            authors: $authors,
                            coverUrl: $coverUrl ?: "https://archive.org/services/img/{$firstIa}",
                            description: $desc,
                            publisher: 'Internet Archive',
                            previewLink: "https://archive.org/details/{$firstIa}",
                            webReaderLink: "https://archive.org/embed/{$firstIa}",
                            availability: 'read_now',
                        );
                        continue;
                    }

                    $items[] = new BookData(
                        source: 'google_books',
                        externalId: $workKey,
                        title: $title,
                        authors: $authors,
                        coverUrl: $coverUrl,
                        description: $desc,
                        availability: 'external',
                        previewLink: "https://openlibrary.org/works/{$workKey}"
                    );
                }

                $total = (int) ($response->json('numFound') ?? count($items));

                if ($cacheKey !== null) {
                    Cache::put($cacheKey, [
                        'items' => array_map(fn (BookData $item) => $item->toArray(), $items),
                        'total' => $total,
                        'failed' => false,
                    ], BookApi::cacheTtl());
                }

                return [
                    'items' => $items,
                    'total' => $total,
                    'failed' => false,
                ];
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return ['items' => [], 'total' => null, 'failed' => true];
    }

    public function find(string $id): ?BookData
    {
        $key = 'gbooks:book:'.$id;

        $cached = Cache::get($key);

        if (is_array($cached)) {
            return BookData::fromArray($cached);
        }

        // If ID is from Open Library fallback (e.g. OL110971W), query Open Library directly
        if (str_starts_with($id, 'OL')) {
            try {
                $response = Http::withOptions(BookApi::httpOptions())->timeout(BookApi::timeout())
                    ->get("https://openlibrary.org/works/{$id}.json");

                if ($response->successful()) {
                    $data = $response->json() ?? [];
                    $covers = $data['covers'] ?? [];
                    $coverId = ! empty($covers) && $covers[0] > 0 ? $covers[0] : null;

                    $desc = $data['description'] ?? null;
                    if (is_array($desc)) {
                        $desc = $desc['value'] ?? null;
                    }

                    $book = new BookData(
                        source: 'google_books',
                        externalId: $id,
                        title: $data['title'] ?? "Buku {$id}",
                        authors: ['Open Library / Penulis'],
                        coverUrl: $coverId ? "https://covers.openlibrary.org/b/id/{$coverId}-M.jpg" : null,
                        description: is_string($desc) ? $desc : null,
                        availability: 'external',
                        previewLink: "https://openlibrary.org/works/{$id}"
                    );

                    Cache::put($key, $book->toArray(), BookApi::cacheTtl());

                    return $book;
                }
            } catch (\Throwable $e) {
                report($e);
            }

            return null;
        }

        try {
            $params = [];
            if ($apiKey = config('services.books.google_key')) {
                $params['key'] = $apiKey;
            }

            $response = Http::withOptions(BookApi::httpOptions())->timeout(BookApi::timeout())
                ->get(config('services.books.google_base')."/volumes/{$id}", $params);

            if ($response->successful()) {
                $book = BookData::fromGoogle($response->json() ?? []);
                Cache::put($key, $book->toArray(), BookApi::cacheTtl());

                return $book;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return null;
    }
}
