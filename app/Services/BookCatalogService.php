<?php

namespace App\Services;

use App\DTOs\BookData;

/**
 * Facade over the external providers: merges search results, and
 * picks curated books for the home page.
 */
class BookCatalogService
{
    public function __construct(
        private readonly GoogleBooksService $google,
        private readonly GutendexService $gutenberg,
    ) {
    }

    /**
     * Merged search across providers. Gutendex first (those are readable
     * in-site), then Google Books.
     *
     * @return array{items: BookData[], failed: bool, hasMore: bool}
     */
    public function search(string $query, int $page = 1): array
    {
        $query = trim(mb_substr($query, 0, 100));

        if ($query === '') {
            return ['items' => [], 'failed' => false, 'hasMore' => false];
        }

        $gut = $this->gutenberg->search($query, $page);
        $goo = $this->google->search($query, $page);

        $gutIsFallback = (bool) ($gut['fallback'] ?? false);

        if ($gutIsFallback && ! empty($goo['items'])) {
            $items = $goo['items'];
            $fallback = false;
        } else {
            $items = [...$gut['items'], ...$goo['items']];
            $fallback = $gutIsFallback && ! empty($gut['items']);
        }

        return [
            'items' => $items,
            'failed' => $gut['failed'] && $goo['failed'],
            'hasMore' => (! $gutIsFallback && ($gut['total'] === null || $gut['total'] > $page * 32))
                || (! $goo['failed'] && ($goo['total'] === null || $goo['total'] > ($page - 1) * 20 + 20)),
            'fallback' => $fallback,
        ];
    }

    /** Readable public-domain picks for the home page. */
    public function popularReadable(int $count = 12): array
    {
        $items = $this->gutenberg->popular(1)['items'] ?? [];

        if (empty($items)) {
            $items = GutendexService::classicsCatalog();
        }

        return array_slice($items, 0, $count);
    }

    /** Google Books discovery picks for the home page. */
    public function curated(string $subject = 'fiction', int $count = 12): array
    {
        $googleItems = $this->google->search("subject:{$subject}", 1)['items'] ?? [];

        if (! empty($googleItems)) {
            return array_slice($googleItems, 0, $count);
        }

        // Fallback to Gutendex picks or classics catalog if Google Books API is unavailable or rate-limited
        $items = $this->gutenberg->popular(1)['items'] ?? [];
        if (empty($items)) {
            $items = GutendexService::classicsCatalog();
        }

        return array_slice($items, 10, $count);
    }

    public function gutendex(): GutendexService
    {
        return $this->gutenberg;
    }

    public function google(): GoogleBooksService
    {
        return $this->google;
    }
}
