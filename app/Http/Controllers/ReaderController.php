<?php

namespace App\Http\Controllers;

use App\Models\LocalBook;
use App\Services\BookCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * In-site text reader. Only plain text from Project Gutenberg and
 * local .txt books is rendered; progress is a character offset.
 */
class ReaderController extends Controller
{
    private const CHUNK = 24000;

    public function __construct(private readonly BookCatalogService $catalog)
    {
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
                    $book = new \App\DTOs\BookData(
                        source: 'gutendex',
                        externalId: $id,
                        title: $request->query('title') ?: "Karya Klasik #{$id}",
                        authors: ['Project Gutenberg'],
                        coverUrl: "https://www.gutenberg.org/cache/epub/{$id}/pg{$id}.cover.medium.jpg",
                        textUrl: $textUrl,
                        availability: 'read_now'
                    );

                    return $this->renderReader(
                        $text,
                        $book->title,
                        $book,
                        $request,
                    );
                }
            }

            abort_if(! $providerFailed, 404, 'Bukunya tidak tersedia untuk dibaca di sini.');

            abort(503, 'Katalognya lagi susah dihubungi. Coba lagi sebentar, ya.');
        }

        abort_if(! $book->textUrl, 404, 'Buku ini tidak tersedia untuk dibaca di sini.');

        $text = $this->catalog->gutendex()->fetchText($book->textUrl);

        if ($text === null) {
            // The text file host is unreachable; be honest instead of a bare 404.
            return response()->view('books.provider-down', [], 503);
        }

        return $this->renderReader(
            $text,
            $book->title,
            $book,
            $request,
        );
    }

    public function google(string $id)
    {
        $book = $this->catalog->google()->find($id);
        abort_if(! $book, 404);

        // Google text is never fetched in-site: only the provider's own web reader.
        abort_unless($book->webReaderLink || $book->previewLink, 404, 'Buku ini tidak tersedia untuk dibaca online.');

        return redirect()->away($this->safeExternal($book->webReaderLink ?: $book->previewLink));
    }

    public function local(LocalBook $book, Request $request)
    {
        abort_unless($book->is_published || auth()?->user()?->is_admin, 404);
        abort_if($book->reading_format !== 'txt' || ! $book->file_path, 404, 'Hanya buku .txt yang bisa dibaca di sini.');

        $text = \Illuminate\Support\Facades\Storage::disk('local')->get($book->file_path);

        return $this->renderReader($text, $book->title, null, $request, $book->id, $book);
    }

    private function safeExternal(?string $url): string
    {
        return \App\Services\BookApi::safeUrl($url) ?? route('home');
    }

    private function renderReader(?string $text, string $title, $book, Request $request, ?int $localId = null, ?LocalBook $localBook = null)
    {
        abort_if($text === null, 404, 'Isi buku tidak bisa diambil saat ini. Coba lagi nanti ya.');

        $offset = (int) $request->query('offset', 0);
        $offset = max(0, min($offset, max(0, mb_strlen($text) - 200)));
        $chunk = mb_substr($text, $offset, self::CHUNK);

        $readerUrl = $localId
            ? route('reader.local', ['book' => $localId])
            : route('reader.gutendex', ['id' => $book->externalId]);

        $backUrl = $localBook
            ? route('books.local.show', $localBook)
            : ($book
                ? route('books.external.show', ['source' => $book->source, 'id' => $book->externalId, 'title' => $book->title])
                : route('home'));

        return view('reader.show', [
            'title' => $title,
            'chunk' => $chunk,
            'offset' => $offset,
            'totalLength' => mb_strlen($text),
            'chunkSize' => self::CHUNK,
            'readerUrl' => $readerUrl,
            'backUrl' => $backUrl,
            'book' => $book,
            'localId' => $localId,
        ]);
    }
}
