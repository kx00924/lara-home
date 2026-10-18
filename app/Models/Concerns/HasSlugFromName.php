<?php

namespace App\Models\Concerns;

/** Slug generated from `name` on save, unique within the table (works for non-Latin names too). */
trait HasSlugFromName
{
    public static function bootHasSlugFromName(): void
    {
        static::saving(function ($model) {
            if (blank($model->slug) || $model->isDirty('name')) {
                $model->slug = unique_slug($model, $model->name, static::slugPrefix());
            }
        });
    }

    protected static function slugPrefix(): string
    {
        return strtolower(class_basename(static::class));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }
}
