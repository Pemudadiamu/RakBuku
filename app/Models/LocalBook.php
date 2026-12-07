<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class LocalBook extends Model
{
    protected $fillable = [
        'category_id', 'title', 'slug', 'authors', 'description', 'cover_path',
        'file_path', 'language', 'published_at', 'reading_format',
        'is_published', 'submission_status', 'rejection_reason',
        'external_source', 'external_id',
        'rights_confirmed_at', 'created_by',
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

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviews()
    {
        return $this->hasMany(BookReview::class)->latest();
    }

    public function scopePubliclyVisible($query)
    {
        return $query->where('is_published', true)
            ->where('submission_status', 'approved');
    }

    public function isPubliclyVisible(): bool
    {
        return $this->is_published && $this->submission_status === 'approved';
    }

    public function isReadableInSite(): bool
    {
        return in_array($this->reading_format, ['txt', 'pdf'], true) && ! blank($this->file_path);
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
