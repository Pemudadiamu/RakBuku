<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\LocalBook;
use App\Services\BookCatalogService;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private readonly BookCatalogService $catalog)
    {
    }

    /** Catalog landing with categories and quick suggestions. */
    public function index()
    {
        return view('books.index', [
            'categories' => Category::orderBy('name')->get(),
            'suggestions' => $this->catalog->curated('fiction', 8),
        ]);
    }

    public function search(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));
        $page = (int) ($validated['page'] ?? 1);

        if ($query === '') {
            return view('books.search', ['results' => null, 'q' => $query, 'page' => 1]);
        }

        $results = $this->catalog->search($query, $page);

        return view('books.search', [
            'results' => $results,
            'q' => $query,
            'page' => $page,
            'fallback' => (bool) ($results['fallback'] ?? false),
        ]);
    }

    public function show(string $source, string $id)
    {
        $providerFailed = false;

        $book = $source === 'google_books'
            ? $this->catalog->google()->find($id)
            : $this->catalog->gutendex()->find($id, $providerFailed);

        if (! $book) {
            if ($source === 'gutendex' && is_numeric($id) && $providerFailed) {
                $book = new \App\DTOs\BookData(
                    source: 'gutendex',
                    externalId: $id,
                    title: request('title') ?: "Karya Klasik #{$id}",
                    authors: ['Project Gutenberg'],
                    coverUrl: "https://www.gutenberg.org/cache/epub/{$id}/pg{$id}.cover.medium.jpg",
                    textUrl: "https://www.gutenberg.org/ebooks/{$id}.txt.utf-8",
                    availability: 'read_now'
                );

                return view('books.show', ['book' => $book]);
            }

            // Provider unreachable is transient — say so instead of a misleading 404.
            abort_if(! $providerFailed, 404, 'Bukunya nggak ditemukan.');

            return response()->view('books.provider-down', [], 503);
        }

        return view('books.show', ['book' => $book]);
    }

    public function showLocal(LocalBook $localBook)
    {
        abort_unless($localBook->is_published || auth()?->user()?->is_admin, 404);

        return view('books.show-local', ['book' => $localBook]);
    }
}
