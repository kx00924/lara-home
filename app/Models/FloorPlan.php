<?php

namespace App\Models;

use App\Models\Concerns\HasSlugFromName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A floor plan type (studio, 2 bedroom, duplex …) that designs belong to. */
class FloorPlan extends Model
{
    use HasSlugFromName;

    protected $fillable = ['name', 'slug', 'description', 'image', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function designs(): HasMany
    {
        return $this->hasMany(Design::class);
    }
}
