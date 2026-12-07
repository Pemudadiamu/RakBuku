<?php

namespace App\Http\Controllers;

use App\Models\BookReview;
use App\Services\BadgeService;
use Illuminate\Http\Request;

class BookReviewController extends Controller
{
    public function __construct(private readonly BadgeService $badges)
    {
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'source' => ['required', 'in:google_books,gutendex,archive,wikisource,local'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'local_book_id' => ['nullable', 'integer', 'exists:local_books,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['nullable', 'string', 'max:1500'],
        ]);

        $isLocal = $validated['source'] === 'local';
        abort_if($isLocal xor ! empty($validated['local_book_id']), 422, 'Identitas buku tidak valid.');
        abort_if(! $isLocal && blank($validated['external_id'] ?? null), 422, 'Identitas buku tidak valid.');

        $match = [
            'user_id' => $request->user()->id,
            'source' => $validated['source'],
            'external_id' => $isLocal ? null : $validated['external_id'],
            'local_book_id' => $isLocal ? $validated['local_book_id'] : null,
        ];

        BookReview::updateOrCreate($match, [
            'rating' => $validated['rating'],
            'body' => trim((string) ($validated['body'] ?? '')) ?: null,
        ]);

        $this->badges->syncFor($request->user());

        return back()->with('status', 'Rating dan ulasanmu berhasil disimpan!');
    }

    public function destroy(Request $request, BookReview $review)
    {
        $user = $request->user();
        abort_unless($user->is_admin || $review->user_id === $user->id, 403, 'Kamu tidak berhak menghapus ulasan ini.');

        $review->delete();

        return back()->with('status', 'Ulasan dihapus.');
    }
}
