<?php

namespace App\DTOs;

/**
 * Normalized view model for a book coming from any provider
 * (Google Books, Gutendex, or a local record).
 */
class BookData
{
    public function __construct(
        public readonly string $source,
        public readonly string $externalId,
        public readonly string $title,
        public readonly array $authors = [],
        public readonly ?string $description = null,
        public readonly ?string $coverUrl = null,
        public readonly ?string $publisher = null,
        public readonly ?string $publishedDate = null,
        public readonly array $categories = [],
        public readonly ?string $language = null,
        public readonly ?int $pageCount = null,
        public readonly ?string $isbn = null,
        public readonly ?string $previewLink = null,
        public readonly ?string $webReaderLink = null,
        public readonly ?string $textUrl = null,
        public readonly string $availability = 'none', // read_now | preview | external | none
    ) {
    }

    public function authorsLabel(): string
    {
        return implode(', ', $this->authors) ?: 'Tanpa penulis';
    }

    /** One of: read_now | preview | external | none */
    public static function availabilityFromGoogle(array $volumeInfo, array $accessInfo): string
    {
        $viewability = $accessInfo['viewability'] ?? '';

        return match ($viewability) {
            'ALL_PAGES' => 'read_now',
            'PARTIAL_PAGES' => 'preview',
            'NO_PAGES' => isset($volumeInfo['previewLink']) ? 'external' : 'none',
            default => isset($volumeInfo['previewLink']) ? 'preview' : 'none',
        };
    }

    public static function fromGoogle(array $item): self
    {
        $vi = $item['volumeInfo'] ?? [];
        $ai = $item['accessInfo'] ?? [];
        $isbn = null;

        foreach ($vi['industryIdentifiers'] ?? [] as $id) {
            if (($id['type'] ?? '') === 'ISBN_13') {
                $isbn = $id['identifier'] ?? null;
                break;
            }
        }

        $cover = $vi['imageLinks']['thumbnail'] ?? $vi['imageLinks']['smallThumbnail'] ?? null;
        // Google serves http:// image links; force https to avoid mixed-content blocking.
        if (is_string($cover)) {
            $cover = str_replace('http://', 'https://', $cover);
        }

        return new self(
            source: 'google_books',
            externalId: $item['id'] ?? '',
            title: $vi['title'] ?? '(tanpa judul)',
            authors: $vi['authors'] ?? [],
            description: $vi['description'] ?? null,
            coverUrl: $cover,
            publisher: $vi['publisher'] ?? null,
            publishedDate: $vi['publishedDate'] ?? null,
            categories: $vi['categories'] ?? [],
            language: $vi['language'] ?? null,
            pageCount: isset($vi['pageCount']) ? (int) $vi['pageCount'] : null,
            isbn: $isbn,
            previewLink: $vi['previewLink'] ?? null,
            webReaderLink: $ai['webReaderLink'] ?? null,
            availability: self::availabilityFromGoogle($vi, $ai),
        );
    }

    public static function fromGutendex(array $book): self
    {
        $formats = $book['formats'] ?? [];
        $textUrl = $formats['text/plain; charset=utf-8']
            ?? $formats['text/plain; charset=us-ascii']
            ?? $formats['text/plain']
            ?? null;

        $summary = null;
        if (! empty($book['summaries']) && is_array($book['summaries'])) {
            $summary = implode("\n\n", array_filter($book['summaries'], 'is_string'));
        }

        return new self(
            source: 'gutendex',
            externalId: (string) ($book['id'] ?? ''),
            title: $book['title'] ?? '(tanpa judul)',
            authors: array_map(
                fn (array $a) => $a['name'] ?? 'Tanpa penulis',
                $book['authors'] ?? []
            ),
            description: $summary ?: null,
            coverUrl: $formats['image/jpeg'] ?? null,
            publisher: 'Project Gutenberg',
            publishedDate: null,
            categories: array_slice($book['subjects'] ?? [], 0, 8),
            language: ($book['languages'][0] ?? null),
            pageCount: null,
            isbn: null,
            previewLink: null,
            webReaderLink: null,
            textUrl: $textUrl,
            availability: $textUrl ? 'read_now' : 'none',
        );
    }

    /** Cache-safe array representation (never cache DTO objects directly). */
    public function toArray(): array
    {
        return [
            'source' => $this->source,
            'externalId' => $this->externalId,
            'title' => $this->title,
            'authors' => $this->authors,
            'description' => $this->description,
            'coverUrl' => $this->coverUrl,
            'publisher' => $this->publisher,
            'publishedDate' => $this->publishedDate,
            'categories' => $this->categories,
            'language' => $this->language,
            'pageCount' => $this->pageCount,
            'isbn' => $this->isbn,
            'previewLink' => $this->previewLink,
            'webReaderLink' => $this->webReaderLink,
            'textUrl' => $this->textUrl,
            'availability' => $this->availability,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            source: $data['source'],
            externalId: $data['externalId'],
            title: $data['title'],
            authors: $data['authors'] ?? [],
            description: $data['description'] ?? null,
            coverUrl: $data['coverUrl'] ?? null,
            publisher: $data['publisher'] ?? null,
            publishedDate: $data['publishedDate'] ?? null,
            categories: $data['categories'] ?? [],
            language: $data['language'] ?? null,
            pageCount: isset($data['pageCount']) ? (int) $data['pageCount'] : null,
            isbn: $data['isbn'] ?? null,
            previewLink: $data['previewLink'] ?? null,
            webReaderLink: $data['webReaderLink'] ?? null,
            textUrl: $data['textUrl'] ?? null,
            availability: $data['availability'] ?? 'none',
        );
    }

    /** Minimal data persisted with favorites/history so cards still render offline. */
    public function snapshot(): array
    {
        return [
            'title' => $this->title,
            'authors' => $this->authorsLabel(),
            'cover' => $this->coverUrl,
        ];
    }

    public static function fromLocalBook(\App\Models\LocalBook $book): self
    {
        return new self(
            source: 'local',
            externalId: $book->slug,
            title: $book->title,
            authors: $book->authors ?? [],
            description: $book->description,
            coverUrl: $book->cover_path ? asset('storage/'.$book->cover_path) : null,
            publisher: $book->creator ? 'Kontribusi: '.$book->creator->name : 'Koleksi RakBuku',
            publishedDate: $book->published_at?->format('Y'),
            categories: $book->category ? [$book->category->name] : [],
            language: $book->language ?: 'id',
            availability: $book->isReadableInSite() ? 'read_now' : 'none',
        );
    }

    public function sourceLabel(): string
    {
        return match ($this->source) {
            'gutendex' => 'Gutenberg',
            'archive' => 'Archive ID',
            'wikisource' => 'Wikisource ID',
            'local' => 'Karya Lokal',
            default => 'Google',
        };
    }

    public function detailUrl(): string
    {
        if ($this->source === 'local') {
            return route('books.local.show', $this->externalId);
        }

        return route('books.external.show', [
            'source' => $this->source,
            'id' => $this->externalId,
            'title' => $this->title,
        ]);
    }

    public function actionLabel(): string
    {
        return match ($this->availability) {
            'read_now' => 'Baca sekarang',
            'preview' => 'Pratinjau',
            'external' => 'Baca di penyedia',
            default => 'Tidak tersedia dibaca online',
        };
    }
}
