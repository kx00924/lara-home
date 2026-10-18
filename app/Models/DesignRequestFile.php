<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A file attached to a custom order: customer photos / requirement images, or the admin's result files. */
class DesignRequestFile extends Model
{
    protected $fillable = ['design_request_id', 'kind', 'path', 'name', 'mime', 'size', 'caption', 'sort_order'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(DesignRequest::class, 'design_request_id');
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }
}
