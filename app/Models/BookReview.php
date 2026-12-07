<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookReview extends Model
{
    protected $fillable = ['user_id', 'source', 'external_id', 'local_book_id', 'rating', 'body'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function localBook()
    {
        return $this->belongsTo(LocalBook::class);
    }
}
