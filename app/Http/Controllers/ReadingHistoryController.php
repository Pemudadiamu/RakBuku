<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\ReadingHistory;
use Illuminate\Http\Request;

class ReadingHistoryController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'source' => ['required', 'in:google_books,gutendex,archive,wikisource,local'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'local_book_id' => ['nullable', 'integer', 'exists:local_books,id'],
            'progress' => ['required', 'integer', 'min:0', 'max:20000000'],
            'title' => ['nullable', 'string', 'max:300'],
            'cover' => ['nullable', 'url:http,https', 'max:2000'],
        ]);

        $isLocal = $validated['source'] === 'local';
        abort_if($isLocal xor ! empty($validated['local_book_id']), 422, 'Identitas buku tidak valid.');
        abort_if(! $isLocal && blank($validated['external_id'] ?? null), 422, 'Identitas buku tidak valid.');

        $attributes = [
            'user_id' => $request->user()->id,
            'source' => $validated['source'],
            'external_id' => $isLocal ? null : ($validated['external_id'] ?? null),
            'local_book_id' => $validated['local_book_id'] ?? null,
        ];

        ReadingHistory::updateOrCreate(
            $attributes,
            [
                'progress' => $validated['progress'],
                'snapshot' => $isLocal ? null : [
                    'title' => $validated['title'] ?? '(tanpa judul)',
                    'cover' => $validated['cover'] ?? null,
                ],
                'last_read_at' => now(),
            ]
        );

        app(\App\Services\BadgeService::class)->syncFor($request->user());

        return response()->json(['ok' => true]);
    }
}
