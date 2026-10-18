<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A purchase of a design or of a media item (book / video). Exactly one of the two is set. */
class Order extends Model
{
    public const STATUSES = ['pending', 'paid', 'failed', 'refunded'];

    protected $fillable = ['user_id', 'design_id', 'media_item_id', 'amount', 'currency', 'status', 'provider', 'provider_ref', 'paid_at'];

    protected $casts = ['amount' => 'float', 'paid_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(Design::class);
    }

    public function mediaItem(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class);
    }

    /** The purchased thing: a Design or a MediaItem (null when it was deleted). */
    public function getItemAttribute(): Design|MediaItem|null
    {
        return $this->media_item_id ? $this->mediaItem : $this->design;
    }

    public function getItemTitleAttribute(): string
    {
        return $this->item?->title ?? ($this->media_item_id ? 'Deleted item' : 'Deleted design');
    }

    public function getItemCoverAttribute(): ?string
    {
        $item = $this->item;

        return $item instanceof MediaItem ? $item->cover_image : $item?->cover;
    }

    public function getItemUrlAttribute(): ?string
    {
        $item = $this->item;
        if (! $item) {
            return null;
        }

        return $item instanceof MediaItem ? route('media.show', [$item->type === 'video' ? 'videos' : 'books', $item]) : route('designs.show', $item);
    }

    public function markPaid(?string $ref = null): void
    {
        if ($this->status === 'paid') {
            return;
        }
        $this->status = 'paid';
        $this->paid_at = now();
        if ($ref) {
            $this->provider_ref = $ref;
        }
        $this->save();
        if ($this->media_item_id) {
            $this->mediaItem()->increment('purchases');
        } else {
            $this->design()->increment('purchases');
            $this->design()->increment('trending_score', 25);
        }
    }

    /** Takes a sale back off the purchased item's counter (status leaving "paid", or deletion). */
    public function unmarkPaid(): void
    {
        if ($this->media_item_id) {
            $this->mediaItem()->decrement('purchases');
        } else {
            $this->design()->decrement('purchases');
        }
    }
}
