<?php

namespace App\Http\Controllers;

use App\DTOs\BookData;
use App\Models\Bookmark;
use App\Models\Favorite;
use App\Models\ReadingHistory;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'source' => ['required', 'in:google_books,gutendex,archive,wikisource,local'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'local_book_id' => ['nullable', 'integer', 'exists:local_books,id'],
            'title' => ['nullable', 'string', 'max:300'],
            'authors' => ['nullable', 'string', 'max:300'],
            'cover' => ['nullable', 'url:http,https', 'max:2000'],
        ]);

        $isLocal = $validated['source'] === 'local';
        abort_if($isLocal xor ! empty($validated['local_book_id']), 422, 'Identitas buku tidak valid.');
        abort_if(! $isLocal && blank($validated['external_id'] ?? null), 422, 'Identitas buku tidak valid.');

        $favorite = Favorite::firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'source' => $validated['source'],
                'external_id' => $isLocal ? null : ($validated['external_id'] ?? null),
                'local_book_id' => $validated['local_book_id'] ?? null,
            ],
            [
                'snapshot' => $isLocal ? null : [
                    'title' => $validated['title'] ?? '(tanpa judul)',
                    'authors' => $validated['authors'] ?? '',
                    'cover' => $validated['cover'] ?? null,
                ],
            ]
        );

        app(\App\Services\BadgeService::class)->syncFor($request->user());

        return back()->with('status', $favorite->wasRecentlyCreated
            ? 'Ditambahkan ke favorit. Yaz!'
            : 'Buku ini udah ada di favoritmu.');
    }

    public function destroy(Request $request, Favorite $favorite)
    {
        abort_unless($favorite->user_id === $request->user()->id, 403, 'Ini bukan favoritmu.');

        $favorite->delete();

        return back()->with('status', 'Favorit dihapus.');
    }
}

