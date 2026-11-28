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

        try {
            $params = [
                'q' => $query,
                'startIndex' => ($page - 1) * $perPage,
                'maxResults' => $perPage,
            ];

            if ($key = config('services.books.google_key')) {
                $params['key'] = $key;
            }

            $response = Http::withOptions(BookApi::httpOptions())->timeout(BookApi::timeout())
                ->retry(1, 200)
                ->get(config('services.books.google_base').'/volumes', $params);

            if ($response->failed()) {
                return ['items' => [], 'total' => null, 'failed' => true]; // not cached: provider may recover
            }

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
                'total' => isset($data['totalItems']) ? (int) $data['totalItems'] : null,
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

    public function find(string $id): ?BookData
    {
        $key = 'gbooks:book:'.$id;

        $cached = Cache::get($key);

        if (is_array($cached)) {
            return BookData::fromArray($cached);
        }

        try {
            $params = [];
            if ($key = config('services.books.google_key')) {
                $params['key'] = $key;
            }

            $response = Http::withOptions(BookApi::httpOptions())->timeout(BookApi::timeout())
                ->retry(1, 200)
                ->get(config('services.books.google_base')."/volumes/{$id}", $params);

            if ($response->failed()) {
                return null;
            }

            $book = BookData::fromGoogle($response->json() ?? []);

            Cache::put($key, $book->toArray(), BookApi::cacheTtl());

            return $book;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
