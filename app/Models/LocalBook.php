<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LocalBook extends Model
{
    protected $fillable = [
        'category_id', 'title', 'slug', 'authors', 'description', 'cover_path',
        'file_path', 'language', 'published_at', 'reading_format',
        'is_published', 'rights_confirmed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'authors' => 'array',
            'published_at' => 'date',
            'is_published' => 'boolean',
            'rights_confirmed_at' => 'datetime',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function getAuthorsLabelAttribute(): string
    {
        return collect($this->authors ?? [])->implode(', ') ?: 'Tanpa penulis';
    }

    public static function booted(): void
    {
        static::creating(function (self $book) {
            if (blank($book->slug)) {
                $book->slug = Str::slug($book->title).'-'.Str::lower(Str::random(6));
            }
        });
    }
}
