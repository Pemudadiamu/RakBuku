<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Favorite extends Model
{
    protected $fillable = ['user_id', 'source', 'external_id', 'local_book_id', 'snapshot'];

    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function localBook()
    {
        return $this->belongsTo(LocalBook::class);
    }

    /** Is this book (by identity) already favorited by the current user? */
    public static function isFavorited(string $source, string $externalId): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        return static::where('user_id', $user->id)
            ->where('source', $source)
            ->where('external_id', $externalId)
            ->exists();
    }

    /** Display data for cards, even when the API is unreachable. */
    public function getDisplayAttribute(): array
    {
        if ($this->localBook) {
            return [
                'title' => $this->localBook->title,
                'authors' => $this->localBook->authors_label,
                'cover' => $this->localBook->cover_path ? asset('storage/'.$this->localBook->cover_path) : null,
                'detail_url' => route('books.local.show', $this->localBook->slug),
            ];
        }

        return [
            'title' => $this->snapshot['title'] ?? '(tanpa judul)',
            'authors' => $this->snapshot['authors'] ?? '',
            'cover' => $this->snapshot['cover'] ?? null,
            'detail_url' => route('books.external.show', ['source' => $this->source, 'id' => $this->external_id]),
        ];
    }
}
