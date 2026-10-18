<?php

namespace App\Http\Controllers;

use App\Models\MediaCategory;
use App\Models\MediaItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Books and videos for customers: /books and /videos listings, the detail page
 * and the protected file (PDF or video) behind a free item or a paid order.
 */
class MediaController extends Controller
{
    public const SORTS = ['newest', 'popular', 'priceAsc', 'priceDesc'];

    /** URL segment ("books" / "videos") to item type ("book" / "video"). */
    public static function typeOf(string $segment): string
    {
        return $segment === 'videos' ? 'video' : 'book';
    }

    public static function segmentOf(string $type): string
    {
        return $type === 'video' ? 'videos' : 'books';
    }

    public function index(Request $request, string $type)
    {
        $kind = self::typeOf($type);
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'category' => (string) $request->query('category', ''),
            'price' => in_array($request->query('price'), ['free', 'paid']) ? $request->query('price') : '',
            'sort' => in_array($request->query('sort'), self::SORTS) ? $request->query('sort') : 'newest',
        ];
        $query = MediaItem::active()->ofType($kind)->with('category')->search($filters['q']);
        if ($filters['category'] !== '') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $filters['category']));
        }
        if ($filters['price'] === 'free') {
            $query->where('price', '<=', 0);
        } elseif ($filters['price'] === 'paid') {
            $query->where('price', '>', 0);
        }
        match ($filters['sort']) {
            'popular' => $query->orderByDesc('views')->orderByDesc('purchases'),
            'priceAsc' => $query->orderBy('price')->orderByDesc('created_at'),
            'priceDesc' => $query->orderByDesc('price')->orderByDesc('created_at'),
            default => $query->orderByDesc('featured')->orderByDesc('created_at'),
        };

        return view('media.index', [
            'type' => $type,
            'kind' => $kind,
            'items' => $query->paginate(12)->withQueryString(),
            'filters' => $filters,
            'categories' => MediaCategory::active()->ofType($kind)->withCount(['items' => fn ($q) => $q->where('is_active', true)])->get(),
            'owned' => $this->ownedIds($request),
            'title' => __('ui.media.'.$type),
        ]);
    }

    public function show(Request $request, string $type, MediaItem $item)
    {
        abort_unless($item->type === self::typeOf($type) && ($item->is_active || $request->user()?->isAdmin()), 404);
        MediaItem::whereKey($item->id)->increment('views');
        $item->load('category');

        return view('media.show', [
            'type' => $type,
            'item' => $item,
            'unlocked' => $item->unlockedFor($request->user()),
            'related' => MediaItem::active()->ofType($item->type)->where('id', '!=', $item->id)
                ->orderByRaw('CASE WHEN media_category_id = ? THEN 0 ELSE 1 END', [$item->media_category_id])
                ->orderByDesc('created_at')->limit(4)->get(),
            'owned' => $this->ownedIds($request),
        ]);
    }

    /** Streams the PDF or video (with HTTP range support, so videos can seek) to visitors who may open it. */
    public function file(Request $request, string $type, MediaItem $item): BinaryFileResponse
    {
        abort_unless($item->type === self::typeOf($type) && ($item->is_active || $request->user()?->isAdmin()), 404);
        abort_unless($item->unlockedFor($request->user()), 403, __('messages.media.locked'));
        abort_unless($item->file_path && Storage::disk('local')->exists($item->file_path), 404, __('messages.media.missing_file'));

        $response = response()->file(Storage::disk('local')->path($item->file_path), ['Content-Type' => $item->file_mime ?: 'application/octet-stream']);
        $response->setContentDisposition($request->boolean('download') ? 'attachment' : 'inline', $item->file_name ?: basename($item->file_path));

        return $response;
    }

    /** @return array<int, int> */
    private function ownedIds(Request $request): array
    {
        return $request->user()
            ? $request->user()->orders()->where('status', 'paid')->whereNotNull('media_item_id')->pluck('media_item_id')->all()
            : [];
    }
}
