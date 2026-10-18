<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A category for books or for videos (`type` keeps the two lists apart). */
class MediaCategory extends Model
{
    public const TYPES = ['book', 'video'];

    protected $fillable = ['type', 'name', 'slug', 'description', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (MediaCategory $c) {
            if (blank($c->slug) || $c->isDirty('name')) {
                $base = Str::slug($c->name) ?: $c->type.'-category-'.strtolower(Str::random(6));
                $slug = $base;
                $i = 1;
                while (static::where('type', $c->type)->where('slug', $slug)->where('id', '!=', $c->id ?? 0)->exists()) {
                    $slug = $base.'-'.(++$i);
                }
                $c->slug = $slug;
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(MediaItem::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }
}
