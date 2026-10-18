<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A book (PDF) or a video (uploaded file) sold like a design: free when the
 * price is 0, otherwise unlocked by a paid order. The file itself lives on the
 * private disk and is streamed through MediaController@file.
 */
class MediaItem extends Model
{
    public const TYPES = ['book', 'video'];

    public const BOOK_MIMES = ['application/pdf', 'application/epub+zip'];

    public const VIDEO_MIMES = ['video/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v'];

    protected $fillable = [
        'type', 'title', 'slug', 'summary', 'description', 'media_category_id', 'cover_image',
        'file_path', 'file_name', 'file_mime', 'file_size', 'author', 'pages', 'duration_seconds',
        'price', 'currency', 'is_active', 'featured', 'views', 'purchases',
    ];

    protected $casts = ['price' => 'float', 'is_active' => 'boolean', 'featured' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (MediaItem $m) {
            if (blank($m->slug) || $m->isDirty('title')) {
                $m->slug = unique_slug($m, $m->title, $m->type);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MediaCategory::class, 'media_category_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getIsFreeAttribute(): bool
    {
        return $this->price <= 0;
    }

    public function getIsVideoAttribute(): bool
    {
        return $this->type === 'video';
    }

    public function getHasFileAttribute(): bool
    {
        return (bool) $this->file_path;
    }

    /** "12 MB", "1.3 GB" */
    public function getFileSizeLabelAttribute(): string
    {
        $bytes = (int) $this->file_size;
        if ($bytes >= 1024 ** 3) {
            return number_format($bytes / 1024 ** 3, 1).' GB';
        }

        return $bytes >= 1024 ** 2 ? number_format($bytes / 1024 ** 2).' MB' : number_format(max(1, $bytes / 1024)).' KB';
    }

    /** "1h 05m" / "12 min" for videos. */
    public function getDurationLabelAttribute(): ?string
    {
        if (! $this->duration_seconds) {
            return null;
        }
        $h = intdiv($this->duration_seconds, 3600);
        $m = intdiv($this->duration_seconds % 3600, 60);

        return $h ? sprintf('%dh %02dm', $h, $m) : "{$m} min";
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOfType(Builder $q, string $type): Builder
    {
        return $q->where('type', $type);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(function (Builder $w) use ($term) {
            foreach (preg_split('/\s+/', $term) as $word) {
                $like = '%'.$word.'%';
                $w->orWhere('title', 'like', $like)->orWhere('summary', 'like', $like)->orWhere('description', 'like', $like)->orWhere('author', 'like', $like);
            }
        });
    }

    /** Whether the given user (or guest) may open the file. */
    public function unlockedFor(?User $user): bool
    {
        if ($this->is_free) {
            return true;
        }
        if (! $user) {
            return false;
        }

        return $user->isAdmin() || $user->ownsMedia($this);
    }
}
