<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One select field of the custom order form (Budget, Timeline …) with admin-managed options. */
class RequestOptionGroup extends Model
{
    protected $fillable = ['name', 'hint', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function options(): HasMany
    {
        return $this->hasMany(RequestOption::class)->orderBy('sort_order')->orderBy('name');
    }

    public function activeOptions(): HasMany
    {
        return $this->options()->where('is_active', true);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }
}
