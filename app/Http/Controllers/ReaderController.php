<?php

namespace App\Http\Controllers;

use App\DTOs\BookData;
use App\Models\LocalBook;
use App\Models\ReadingHistory;
use App\Services\BadgeService;
use App\Services\BookApi;
use App\Services\BookCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * In-site reader supporting:
 * - Streaming plain text (Project Gutenberg, Wikisource Indonesia, local .txt)
 * - In-site embedded flipbook / PDF (Internet Archive Indonesia, local .pdf)
 * - On-demand EN->ID selection translation
 */
class ReaderController extends Controller
{
    private const CHUNK = 24000;

    public function __construct(
        private readonly BookCatalogService $catalog,
        private readonly BadgeService $badges,
    ) {
    }

    public function gutendex(string $id, Request $request)
    {
        $providerFailed = false;
        $book = $this->catalog->gutendex()->find($id, $providerFailed);

        if (! $book) {
            if ($providerFailed && is_numeric($id)) {
                $textUrl = "https://www.gutenberg.org/ebooks/{$id}.txt.utf-8";
                $text = $this->catalog->gutendex()->fetchText($textUrl);

                if ($text !== null) {
                    $book = new BookData(
                        source: 'gutendex',
                        externalId: $id,
                        title: $request->query('title') ?: "Karya Klasik #{$id}",
                        authors: ['Project Gutenberg'],
                        coverUrl: "https://www.gutenberg.org/cache/epub/{$id}/pg{$id}.cover.medium.jpg",
                        textUrl: $textUrl,
                        availability: 'read_now'
                    );

                    return $this->renderReader($text, $book->title, $book, $request);
                }
            }

            abort_if(! $providerFailed, 404, 'Bukunya tidak tersedia untuk dibaca di sini.');

            abort(503, 'Katalognya lagi susah dihubungi. Coba lagi sebentar, ya.');
        }

        abort_if(! $book->textUrl, 404, 'Buku ini tidak tersedia untuk dibaca di sini.');

        $text = $this->catalog->gutendex()->fetchText($book->textUrl);

        if ($text === null) {
            return response()->view('books.provider-down', [], 503);
        }

        return $this->renderReader($text, $book->title, $book, $request);
    }

    public function wikisource(string $id, Request $request)
    {
        $book = $this->catalog->indonesian()->findWikisource($id);
        abort_if(! $book, 404, 'Naskah Wikisource tidak ditemukan.');

        $text = $this->catalog->indonesian()->fetchWikisourceText($id);
        if ($text === null) {
            return response()->view('books.provider-down', [], 503);
        }

        return $this->renderReader($text, $book->title, $book, $request);
    }

    public function archive(string $id, Request $request)
    {
        $book = $this->catalog->indonesian()->findArchive($id);

        if (! $book) {
            abort_unless(preg_match('/^[A-Za-z0-9._\-]+$/', $id), 404);
            $book = new BookData(
                source: 'archive',
                externalId: $id,
                title: $request->query('title') ?: "Buku Arsip #{$id}",
                authors: ['Internet Archive'],
                coverUrl: "https://archive.org/services/img/{$id}",
                previewLink: "https://archive.org/details/{$id}",
                webReaderLink: "https://archive.org/embed/{$id}",
                availability: 'read_now',
            );
        }

        $embedUrl = BookApi::safeUrl($book->webReaderLink ?: "https://archive.org/embed/{$id}");
        abort_unless($embedUrl, 404);

        $this->recordHistory('archive', $book->externalId, null, 0, $book->title, $book->coverUrl);

        return view('reader.embed', [
            'title' => $book->title,
            'authors' => $book->authorsLabel(),
            'embedUrl' => $embedUrl,
            'externalUrl' => $book->previewLink,
            'backUrl' => route('books.external.show', ['source' => 'archive', 'id' => $book->externalId, 'title' => $book->title]),
            'sourceLabel' => 'Flipbook Internet Archive',
        ]);
    }

    public function google(string $id)
    {
        // If community contributed an approved readable file for this book, open it in-site!
        $contribution = LocalBook::publiclyVisible()
            ->where('external_source', 'google_books')
            ->where('external_id', $id)
            ->latest()
            ->first();

        if ($contribution && $contribution->isReadableInSite()) {
            return redirect()->route('reader.local', $contribution->id);
        }

        $book = $this->catalog->google()->find($id);
        abort_if(! $book, 404);

        abort_unless($book->webReaderLink || $book->previewLink, 404, 'Buku ini tidak tersedia untuk dibaca online.');

        return redirect()->away($this->safeExternal($book->webReaderLink ?: $book->previewLink));
    }

    public function local(LocalBook $book, Request $request)
    {
        $user = auth()->user();
        $canRead = $book->isPubliclyVisible()
            || ($user && ($user->is_admin || $book->created_by === $user->id));

        abort_unless($canRead, 404);
        abort_if(! $book->file_path || ! Storage::disk('local')->exists($book->file_path), 404, 'Berkas buku belum tersedia.');

        if ($book->reading_format === 'pdf') {
            $this->recordHistory('local', null, $book->id, 0, $book->title, null);

            return view('reader.embed', [
                'title' => $book->title,
                'authors' => $book->authors_label,
                'embedUrl' => route('reader.local.stream', $book->id),
                'externalUrl' => null,
                'backUrl' => route('books.local.show', $book),
                'sourceLabel' => 'Pembaca PDF Lokal',
            ]);
        }

        abort_if($book->reading_format !== 'txt', 404, 'Hanya berkas .txt dan .pdf yang bisa dibaca langsung di sini.');

        $text = Storage::disk('local')->get($book->file_path);

        return $this->renderReader($text, $book->title, null, $request, $book->id, $book);
    }

    /** Stream authorized private PDF inline for the in-site PDF reader iframe. */
    public function streamLocalPdf(LocalBook $book)
    {
        $user = auth()->user();
        $canRead = $book->isPubliclyVisible()
            || ($user && ($user->is_admin || $book->created_by === $user->id));

        abort_unless($canRead && $book->reading_format === 'pdf' && $book->file_path, 403);
        abort_unless(Storage::disk('local')->exists($book->file_path), 404);

        return Storage::disk('local')->response($book->file_path, $book->slug.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$book->slug.'.pdf"',
        ]);
    }

    /** Translate selected English snippet in reader to Indonesian via free public translation API. */
    public function translate(Request $request)
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'min:1', 'max:400'],
        ]);

        $snippet = trim(preg_replace('/\s+/', ' ', $validated['text']));
        $cacheKey = 'translate:en-id:'.hash('sha256', mb_strtolower($snippet));

        $cached = Cache::get($cacheKey);
        if (is_string($cached)) {
            return response()->json(['translation' => $cached]);
        }

        try {
            $response = Http::withOptions(BookApi::httpOptions())
                ->timeout(6)
                ->get('https://api.mymemory.translated.net/get', [
                    'q' => $snippet,
                    'langpair' => 'en|id',
                ]);

            if ($response->successful()) {
                $translated = trim((string) ($response->json('responseData.translatedText') ?? ''));
                if ($translated !== '') {
                    Cache::put($cacheKey, $translated, 60 * 60 * 24);

                    return response()->json(['translation' => $translated]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'error' => 'Layanan terjemahan sedang sibuk. Coba lagi sebentar ya.',
        ], 503);
    }

    private function safeExternal(?string $url): string
    {
        return BookApi::safeUrl($url) ?? route('home');
    }

    private function renderReader(?string $text, string $title, ?BookData $book, Request $request, ?int $localId = null, ?LocalBook $localBook = null)
    {
        abort_if($text === null, 404, 'Isi buku tidak bisa diambil saat ini. Coba lagi nanti ya.');

        $totalLength = mb_strlen($text);
        $totalPages = max(1, (int) ceil($totalLength / self::CHUNK));

        if ($request->filled('page')) {
            $reqPage = max(1, min((int) $request->query('page'), $totalPages));
            $offset = ($reqPage - 1) * self::CHUNK;
        } else {
            $offset = (int) $request->query('offset', 0);
            $offset = max(0, min($offset, max(0, $totalLength - 200)));
        }

        $currentPage = min($totalPages, (int) floor($offset / self::CHUNK) + 1);
        $chunk = mb_substr($text, $offset, self::CHUNK);
        $wordCount = max(1, str_word_count(strip_tags($text)));
        $estimatedMinutes = max(1, (int) round($wordCount / 220));

        $source = $localId ? 'local' : ($book?->source ?: 'gutendex');

        $readerUrl = match ($source) {
            'local' => route('reader.local', ['book' => $localId]),
            'wikisource' => route('reader.wikisource', ['id' => $book->externalId]),
            default => route('reader.gutendex', ['id' => $book->externalId]),
        };

        $backUrl = $localBook
            ? route('books.local.show', $localBook)
            : ($book
                ? route('books.external.show', ['source' => $book->source, 'id' => $book->externalId, 'title' => $book->title])
                : route('home'));

        // Auto-save reading history for logged-in members so "Lanjut Baca" & badges always stay current
        $this->recordHistory($source, $localId ? null : $book?->externalId, $localId, $offset, $title, $book?->coverUrl);

        return view('reader.show', [
            'title' => $title,
            'chunk' => $chunk,
            'offset' => $offset,
            'totalLength' => $totalLength,
            'chunkSize' => self::CHUNK,
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'estimatedMinutes' => $estimatedMinutes,
            'readerSource' => $source,
            'readerUrl' => $readerUrl,
            'backUrl' => $backUrl,
            'book' => $book,
            'localId' => $localId,
        ]);
    }

    private function recordHistory(string $source, ?string $externalId, ?int $localId, int $progress, string $title, ?string $cover): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        ReadingHistory::updateOrCreate(
            [
                'user_id' => $user->id,
                'source' => $source,
                'external_id' => $localId ? null : $externalId,
                'local_book_id' => $localId,
            ],
            [
                'progress' => $progress,
                'snapshot' => $localId ? null : [
                    'title' => $title,
                    'cover' => $cover,
                ],
                'last_read_at' => now(),
            ]
        );

        $this->badges->syncFor($user);
    }
}
