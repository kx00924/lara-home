<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A custom design order placed by a customer: photos of their home, a furniture
 * layout photo, requirement images, the admin-managed selects and notes. The
 * admin answers with result files and a note; the customer sees it in My Studio.
 */
class DesignRequest extends Model
{
    public const STATUSES = ['new', 'in_review', 'completed', 'cancelled'];

    public const FILE_KINDS = ['photo', 'furniture', 'requirement', 'result'];

    protected $fillable = ['user_id', 'number', 'contact_id', 'floor_plan_id', 'area_sqm', 'notes', 'options', 'status', 'result_note', 'completed_at'];

    protected $casts = ['options' => 'array', 'completed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function floorPlan(): BelongsTo
    {
        return $this->belongsTo(FloorPlan::class);
    }

    public function files(): HasMany
    {
        return $this->hasMany(DesignRequestFile::class)->orderBy('sort_order')->orderBy('id');
    }

    public function filesOfKind(string $kind)
    {
        return $this->files->where('kind', $kind)->values();
    }

    /** Next per-customer order number (1, 2, 3 …). */
    public static function nextNumberFor(User $user): int
    {
        return ((int) static::where('user_id', $user->id)->max('number')) + 1;
    }

    /** Chosen option names keyed by group name, for display. @return array<string, string> */
    public function chosenOptions(): array
    {
        $ids = array_filter(array_map('intval', array_values($this->options ?? [])));
        if (! $ids) {
            return [];
        }

        return RequestOption::with('group')->whereIn('id', $ids)->get()
            ->sortBy(fn (RequestOption $o) => $o->group?->sort_order ?? 0)
            ->mapWithKeys(fn (RequestOption $o) => [$o->group?->name ?? '—' => $o->name])
            ->all();
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(function (Builder $w) use ($term) {
            $w->where('contact_id', 'like', "%$term%")
                ->orWhere('notes', 'like', "%$term%")
                ->orWhere('id', ctype_digit(ltrim($term, '#')) ? (int) ltrim($term, '#') : 0)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$term%")->orWhere('email', 'like', "%$term%"));
        });
    }
}
