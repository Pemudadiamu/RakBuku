<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunityPost extends Model
{
    public const TOPICS = [
        'diskusi' => 'Diskusi Umum',
        'tanya' => 'Pertanyaan (Q&A)',
        'rekomendasi' => 'Rekomendasi',
        'kutipan' => 'Kutipan',
    ];

    protected $fillable = [
        'user_id', 'topic', 'title', 'body', 'is_spoiler',
        'book_source', 'book_external_id', 'local_book_id', 'book_title', 'book_cover',
        'best_comment_id',
    ];

    protected function casts(): array
    {
        return [
            'is_spoiler' => 'boolean',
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

    public function comments()
    {
        return $this->hasMany(CommunityComment::class)->latest();
    }

    public function bestComment()
    {
        return $this->belongsTo(CommunityComment::class, 'best_comment_id');
    }

    public function isQuestion(): bool
    {
        return $this->topic === 'tanya';
    }

    public function likes()
    {
        return $this->hasMany(CommunityLike::class);
    }

    public function isLikedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->relationLoaded('likes')) {
            return $this->likes->contains('user_id', $user->id);
        }

        return $this->likes()->where('user_id', $user->id)->exists();
    }

    public function getTopicLabelAttribute(): string
    {
        return self::TOPICS[$this->topic] ?? 'Diskusi';
    }

    public function getBookUrlAttribute(): ?string
    {
        if ($this->localBook) {
            return route('books.local.show', $this->localBook);
        }

        if ($this->book_source && $this->book_external_id) {
            return route('books.external.show', [
                'source' => $this->book_source,
                'id' => $this->book_external_id,
                'title' => $this->book_title,
            ]);
        }

        return null;
    }
}
