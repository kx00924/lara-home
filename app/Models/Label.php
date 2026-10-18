<?php

namespace App\Models;

use App\Models\Concerns\HasSlugFromName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An image badge (New, Discount, Trending …) an admin can pin on a design card. */
class Label extends Model
{
    use HasSlugFromName;

    protected $fillable = ['name', 'slug', 'description', 'image', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function designs(): HasMany
    {
        return $this->hasMany(Design::class);
    }
}
