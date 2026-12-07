<?php

namespace App\Http\Controllers;

use App\DTOs\BookData;
use App\Models\BookReview;
use App\Models\Category;
use App\Models\CommunityPost;
use App\Models\LocalBook;
use App\Services\BookCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{
    public function __construct(private readonly BookCatalogService $catalog)
    {
    }

    /** Catalog landing with categories, Indonesian picks, and quick suggestions. */
    public function index()
    {
        return view('books.index', [
            'categories' => Category::orderBy('name')->get(),
            'indonesianBooks' => $this->catalog->indonesianPicks(5),
            'suggestions' => $this->catalog->curated('fiction', 10),
            'localBooks' => LocalBook::publiclyVisible()->with(['category', 'creator'])->latest()->limit(8)->get(),
        ]);
    }

    public function search(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'filter' => ['nullable', 'in:all,indonesia,readable,local'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));
        $page = (int) ($validated['page'] ?? 1);
        $filter = (string) ($validated['filter'] ?? 'all');

        if ($query === '' && $filter === 'all') {
            return view('books.search', [
                'results' => null,
                'q' => $query,
                'page' => 1,
                'filter' => $filter,
                'fallback' => false,
            ]);
        }

        if ($query === '' && $filter === 'indonesia') {
            $items = $this->catalog->indonesianPicks(20);
            return view('books.search', [
                'results' => ['items' => $items, 'failed' => false, 'hasMore' => false, 'fallback' => false],
                'q' => '',
                'page' => 1,
                'filter' => $filter,
                'fallback' => false,
            ]);
        }

        if ($query === '' && $filter === 'local') {
            $items = LocalBook::publiclyVisible()
                ->with(['category', 'creator'])
                ->latest()
                ->limit(24)
                ->get()
                ->map(fn (LocalBook $b) => BookData::fromLocalBook($b))
                ->all();

            return view('books.search', [
                'results' => ['items' => $items, 'failed' => false, 'hasMore' => false, 'fallback' => false],
                'q' => '',
                'page' => 1,
                'filter' => $filter,
                'fallback' => false,
            ]);
        }

        if ($query === '' && $filter === 'readable') {
            $items = $this->catalog->popularReadable(20);
            return view('books.search', [
                'results' => ['items' => $items, 'failed' => false, 'hasMore' => false, 'fallback' => false],
                'q' => '',
                'page' => 1,
                'filter' => $filter,
                'fallback' => false,
            ]);
        }

        $results = $this->catalog->search($query, $page, $filter);

        return view('books.search', [
            'results' => $results,
            'q' => $query,
            'page' => $page,
            'filter' => $filter,
            'fallback' => (bool) ($results['fallback'] ?? false),
        ]);
    }

    public function show(string $source, string $id)
    {
        $providerFailed = false;

        $book = match ($source) {
            'google_books' => $this->catalog->google()->find($id),
            'archive' => $this->catalog->indonesian()->findArchive($id, $providerFailed),
            'wikisource' => $this->catalog->indonesian()->findWikisource($id),
            default => $this->catalog->gutendex()->find($id, $providerFailed),
        };

        if (! $book) {
            if ($source === 'gutendex' && is_numeric($id) && $providerFailed) {
                $book = new BookData(
                    source: 'gutendex',
                    externalId: $id,
                    title: request('title') ?: "Karya Klasik #{$id}",
                    authors: ['Project Gutenberg'],
                    coverUrl: "https://www.gutenberg.org/cache/epub/{$id}/pg{$id}.cover.medium.jpg",
                    textUrl: "https://www.gutenberg.org/ebooks/{$id}.txt.utf-8",
                    availability: 'read_now'
                );
            } elseif ($source === 'archive' && preg_match('/^[A-Za-z0-9._\-]+$/', $id) && $providerFailed) {
                $book = new BookData(
                    source: 'archive',
                    externalId: $id,
                    title: request('title') ?: ucwords(str_replace(['-', '_'], ' ', $id)),
                    authors: ['Internet Archive (Indonesia)'],
                    coverUrl: "https://archive.org/services/img/{$id}",
                    publisher: 'Internet Archive',
                    language: 'id',
                    previewLink: "https://archive.org/details/{$id}",
                    webReaderLink: "https://archive.org/embed/{$id}",
                    availability: 'read_now'
                );
            } else {
                abort_if(! $providerFailed, 404, 'Bukunya nggak ditemukan.');

                return response()->view('books.provider-down', [], 503);
            }
        }

        // Check if community contributed an approved readable file for this external book!
        $communityContribution = LocalBook::publiclyVisible()
            ->with('creator.badges')
            ->where('external_source', $book->source)
            ->where('external_id', $book->externalId)
            ->latest()
            ->first();

        $reviews = BookReview::with('user.badges')
            ->where('source', $book->source)
            ->where('external_id', $book->externalId)
            ->latest()
            ->get();

        $relatedPosts = CommunityPost::with('user.badges')
            ->withCount(['comments', 'likes'])
            ->where('book_source', $book->source)
            ->where('book_external_id', $book->externalId)
            ->latest()
            ->limit(5)
            ->get();

        return view('books.show', [
            'book' => $book,
            'communityContribution' => $communityContribution,
            'reviews' => $reviews,
            'avgRating' => $reviews->isNotEmpty() ? round((float) $reviews->avg('rating'), 1) : null,
            'relatedPosts' => $relatedPosts,
        ]);
    }

    public function showLocal(LocalBook $localBook)
    {
        $user = auth()->user();
        $canView = $localBook->isPubliclyVisible()
            || ($user && ($user->is_admin || $localBook->created_by === $user->id));

        abort_unless($canView, 404);

        $localBook->load(['category', 'creator.badges']);

        $reviews = BookReview::with('user.badges')
            ->where('source', 'local')
            ->where('local_book_id', $localBook->id)
            ->latest()
            ->get();

        $relatedPosts = CommunityPost::with('user.badges')
            ->withCount(['comments', 'likes'])
            ->where('local_book_id', $localBook->id)
            ->latest()
            ->limit(5)
            ->get();

        return view('books.show-local', [
            'book' => $localBook,
            'reviews' => $reviews,
            'avgRating' => $reviews->isNotEmpty() ? round((float) $reviews->avg('rating'), 1) : null,
            'relatedPosts' => $relatedPosts,
        ]);
    }

    /** Public download for approved & rights-confirmed local books (or owner/admin). */
    public function downloadLocal(LocalBook $localBook)
    {
        abort_if(! $localBook->file_path || ! Storage::disk('local')->exists($localBook->file_path), 404);

        $user = auth()->user();
        $isPrivileged = $user && ($user->is_admin || $localBook->created_by === $user->id);
        $isPublic = $localBook->isPubliclyVisible() && $localBook->rights_confirmed_at !== null;

        abort_unless($isPublic || $isPrivileged, 403, 'Berkas buku ini belum diizinkan untuk diunduh.');

        return Storage::disk('local')->download($localBook->file_path);
    }
}
