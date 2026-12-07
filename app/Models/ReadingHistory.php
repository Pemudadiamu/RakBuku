<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReadingHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'source', 'external_id', 'local_book_id', 'progress', 'snapshot', 'last_read_at'];

    protected function casts(): array
    {
        return ['last_read_at' => 'datetime', 'snapshot' => 'array'];
    }

    public function localBook()
    {
        return $this->belongsTo(LocalBook::class);
    }

    public function getReaderUrlAttribute(): string
    {
        if ($this->source === 'local' && $this->local_book_id) {
            return route('reader.local', ['book' => $this->local_book_id, 'offset' => $this->progress]);
        }

        if ($this->source === 'google_books') {
            return route('reader.google', ['id' => $this->external_id]);
        }

        if ($this->source === 'archive') {
            return route('reader.archive', ['id' => $this->external_id]);
        }

        if ($this->source === 'wikisource') {
            return route('reader.wikisource', ['id' => $this->external_id, 'offset' => $this->progress]);
        }

        return route('reader.gutendex', ['id' => $this->external_id, 'offset' => $this->progress]);
    }

    public function getDisplayAttribute(): array
    {
        if ($this->localBook) {
            return [
                'title' => $this->localBook->title,
                'cover' => $this->localBook->cover_path ? asset('storage/'.$this->localBook->cover_path) : null,
            ];
        }

        return [
            'title' => $this->snapshot['title'] ?? '(tanpa judul)',
            'cover' => $this->snapshot['cover'] ?? null,
        ];
    }
}
