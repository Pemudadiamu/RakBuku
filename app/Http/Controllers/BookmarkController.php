<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'source' => ['required', 'in:google_books,gutendex,archive,wikisource,local'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'local_book_id' => ['nullable', 'integer', 'exists:local_books,id'],
            'location' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $isLocal = $validated['source'] === 'local';
        abort_if($isLocal xor ! empty($validated['local_book_id']), 422, 'Identitas buku tidak valid.');
        abort_if(! $isLocal && blank($validated['external_id'] ?? null), 422, 'Identitas buku tidak valid.');

        Bookmark::create([
            'user_id' => $request->user()->id,
            'source' => $validated['source'],
            'external_id' => $isLocal ? null : ($validated['external_id'] ?? null),
            'local_book_id' => $validated['local_book_id'] ?? null,
            'location' => $validated['location'],
            'note' => $validated['note'],
        ]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => 'Bookmark disimpan.']);
        }

        return back()->with('status', 'Bookmark disimpan.');
    }

    public function destroy(Request $request, Bookmark $bookmark)
    {
        abort_unless($bookmark->user_id === $request->user()->id, 403, 'Ini bukan bookmarkmu.');

        $bookmark->delete();

        return back()->with('status', 'Bookmark dihapus.');
    }
}
