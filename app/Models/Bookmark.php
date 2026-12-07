<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bookmark extends Model
{
    protected $fillable = ['user_id', 'source', 'external_id', 'local_book_id', 'location', 'note'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function localBook()
    {
        return $this->belongsTo(LocalBook::class);
    }

    public function getReaderUrlAttribute(): string
    {
        if ($this->source === 'local' && $this->local_book_id) {
            return route('reader.local', ['book' => $this->local_book_id, 'offset' => $this->location]);
        }

        if ($this->source === 'google_books') {
            return route('reader.google', ['id' => $this->external_id]);
        }

        if ($this->source === 'archive') {
            return route('reader.archive', ['id' => $this->external_id]);
        }

        if ($this->source === 'wikisource') {
            return route('reader.wikisource', ['id' => $this->external_id, 'offset' => $this->location]);
        }

        return route('reader.gutendex', ['id' => $this->external_id, 'offset' => $this->location]);
    }
}
