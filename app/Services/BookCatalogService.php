<?php

namespace App\Services;

use App\DTOs\BookData;
use App\Models\Category;
use App\Models\LocalBook;

/**
 * Facade over local approved books and external providers:
 * merges search results, Indonesian picks, category feeds, and curated home picks.
 */
class BookCatalogService
{
    public function __construct(
        private readonly GoogleBooksService $google,
        private readonly GutendexService $gutenberg,
        private readonly IndonesianBookService $indonesian,
    ) {
    }

    /**
     * Unified search across local approved books + external providers.
     * Supports filter: all | indonesia | readable | local
     *
     * @return array{items: BookData[], failed: bool, hasMore: bool, fallback: bool}
     */
    public function search(string $query, int $page = 1, string $filter = 'all'): array
    {
        $query = trim(mb_substr($query, 0, 100));

        if ($query === '') {
            return ['items' => [], 'failed' => false, 'hasMore' => false, 'fallback' => false];
        }

        // Local approved books matching the query (shown first on page 1)
        $localItems = $page === 1 ? $this->searchLocal($query) : [];

        if ($filter === 'local') {
            return [
                'items' => $localItems,
                'failed' => false,
                'hasMore' => false,
                'fallback' => false,
            ];
        }

        if ($filter === 'indonesia') {
            $idRes = $this->indonesian->search($query, $page);
            $items = [...$localItems, ...$idRes['items']];

            return [
                'items' => $items,
                'failed' => $idRes['failed'] && empty($items),
                'hasMore' => ! $idRes['failed'] && ($idRes['total'] > $page * 12),
                'fallback' => false,
            ];
        }

        $gut = $this->gutenberg->search($query, $page);
        $goo = $this->google->search($query, $page);

        $gutIsFallback = (bool) ($gut['fallback'] ?? false);

        if ($gutIsFallback && ! empty($goo['items'])) {
            $externalItems = $goo['items'];
            $fallback = false;
        } else {
            $externalItems = [...$gut['items'], ...$goo['items']];
            $fallback = $gutIsFallback && ! empty($gut['items']);
        }

        // Deduplicate by source + externalId
        $items = $this->deduplicate([...$localItems, ...$externalItems]);

        if ($filter === 'readable') {
            $items = array_values(array_filter(
                $items,
                fn (BookData $b) => $b->availability === 'read_now'
            ));
        }

        return [
            'items' => $items,
            'failed' => $gut['failed'] && $goo['failed'] && empty($localItems),
            'hasMore' => (! $gutIsFallback && ($gut['total'] === null || $gut['total'] > $page * 32))
                || (! $goo['failed'] && ($goo['total'] === null || $goo['total'] > ($page - 1) * 20 + 20)),
            'fallback' => $fallback,
        ];
    }

    /** Search approved & published local / community books in SQLite. */
    public function searchLocal(string $query, int $limit = 12): array
    {
        $escaped = str_replace(['%', '_'], ['\%', '\_'], $query);

        return LocalBook::publiclyVisible()
            ->with(['category', 'creator'])
            ->where(function ($q) use ($escaped) {
                $q->where('title', 'like', "%{$escaped}%")
                    ->orWhere('description', 'like', "%{$escaped}%")
                    ->orWhere('authors', 'like', "%{$escaped}%");
            })
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (LocalBook $book) => BookData::fromLocalBook($book))
            ->all();
    }

    /** Readable Indonesian books for Home & Discovery. */
    public function indonesianPicks(int $count = 10): array
    {
        return $this->indonesian->featured($count);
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

    /** Curated discovery picks for the home page. */
    public function curated(string $subject = 'fiction', int $count = 12): array
    {
        $googleItems = $this->google->search("subject:{$subject}", 1)['items'] ?? [];

        if (! empty($googleItems)) {
            return array_slice($googleItems, 0, $count);
        }

        $items = $this->gutenberg->popular(1)['items'] ?? [];
        if (empty($items)) {
            $items = GutendexService::classicsCatalog();
        }

        return array_slice($items, 10, $count);
    }

    /** Live external books mapped to a local Category so category pages are never empty. */
    public function forCategory(Category $category, int $count = 10): array
    {
        $slug = strtolower($category->slug);

        if (str_contains($slug, 'domain-publik') || str_contains($slug, 'klasik')) {
            return $this->popularReadable($count);
        }

        if (str_contains($slug, 'indonesia') || str_contains($slug, 'nusantara')) {
            return $this->indonesianPicks($count);
        }

        $subject = match (true) {
            str_contains($slug, 'non-fiksi'), str_contains($slug, 'referensi') => 'history',
            str_contains($slug, 'fiksi') => 'fiction',
            default => $category->name,
        };

        $items = $this->curated($subject, $count);

        return array_slice($items, 0, $count);
    }

    public function gutendex(): GutendexService
    {
        return $this->gutenberg;
    }

    public function google(): GoogleBooksService
    {
        return $this->google;
    }

    public function indonesian(): IndonesianBookService
    {
        return $this->indonesian;
    }

    private function deduplicate(array $items): array
    {
        $seen = [];
        $unique = [];

        foreach ($items as $item) {
            $k = $item->source.':'.$item->externalId;
            if (! isset($seen[$k])) {
                $seen[$k] = true;
                $unique[] = $item;
            }
        }

        return $unique;
    }
}
