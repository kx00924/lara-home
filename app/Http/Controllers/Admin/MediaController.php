<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Models\MediaCategory;
use App\Models\MediaItem;
use App\Support\LocalImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Admin CRUD for books and videos, including the (large) file upload to the private disk. */
class MediaController extends Controller
{
    use ListsRecords;

    /** Upload limit for the PDF / video file, in kilobytes (1 GB). php.ini must allow it too. */
    public const MAX_FILE_KB = 1048576;

    public function index(Request $request)
    {
        $type = in_array($request->query('type'), MediaItem::TYPES, true) ? $request->query('type') : '';
        $list = $this->listOptions($request, ['title', 'type', 'price', 'views', 'purchases', 'is_active', 'featured', 'created_at'], 'created_at', 'desc');
        $items = MediaItem::with('category')
            ->when($type, fn ($q) => $q->where('type', $type))
            ->search($request->query('q'))
            ->orderBy($list['sort'], $list['dir'])->orderByDesc('id')
            ->paginate($list['perPage'])->withQueryString();

        return view('admin.media.index', ['items' => $items, 'type' => $type, 'q' => $request->query('q')] + $list);
    }

    public function create(Request $request)
    {
        $type = in_array($request->query('type'), MediaItem::TYPES, true) ? $request->query('type') : 'book';

        return $this->form(new MediaItem(['type' => $type, 'is_active' => true, 'price' => 0]));
    }

    public function edit(MediaItem $medium)
    {
        return $this->form($medium);
    }

    private function form(MediaItem $item)
    {
        return view('admin.media.form', [
            'item' => $item,
            'categories' => MediaCategory::orderBy('type')->orderBy('sort_order')->orderBy('name')->get()->groupBy('type'),
        ]);
    }

    public function store(Request $request)
    {
        $item = new MediaItem;
        $this->save($request, $item);

        return redirect()->route('admin.media.edit', $item)->with('success', __('messages.admin.media_created'));
    }

    public function update(Request $request, MediaItem $medium)
    {
        $this->save($request, $medium);

        return redirect()->route('admin.media.edit', $medium)->with('success', __('messages.admin.media_saved'));
    }

    private function save(Request $request, MediaItem $item): void
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(MediaItem::TYPES)],
            'title' => ['required', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'media_category_id' => ['nullable', 'exists:media_categories,id'],
            'cover_image' => ['nullable', 'string', 'max:1000'],
            'author' => ['nullable', 'string', 'max:120'],
            'pages' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'numeric', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'file_path' => ['nullable', 'string', 'max:300', 'starts_with:media/'],
            'file_name' => ['nullable', 'string', 'max:255'],
            'file_mime' => ['nullable', 'string', 'max:100'],
            'file_size' => ['nullable', 'integer', 'min:0'],
        ]);
        $oldFile = $item->file_path;
        $filePath = $data['file_path'] ?? null;
        if ($filePath && ! Storage::disk('local')->exists($filePath)) {
            $filePath = null; // a stale reference from an earlier upload that was cleaned up
        }
        $item->fill([
            'type' => $data['type'],
            'title' => $data['title'],
            'summary' => $data['summary'] ?? '',
            'description' => $data['description'] ?? '',
            'media_category_id' => ($data['media_category_id'] ?? null) ?: null,
            'cover_image' => ($data['cover_image'] ?? null) ? LocalImage::relative($data['cover_image']) : null,
            'author' => $data['author'] ?? null,
            'pages' => $data['type'] === 'book' ? ((int) ($data['pages'] ?? 0) ?: null) : null,
            'duration_seconds' => $data['type'] === 'video' ? ((int) round((float) ($data['duration_minutes'] ?? 0) * 60) ?: null) : null,
            'price' => (float) ($data['price'] ?? 0),
            'file_path' => $filePath,
            'file_name' => $filePath ? ($data['file_name'] ?? basename($filePath)) : null,
            'file_mime' => $filePath ? ($data['file_mime'] ?? null) : null,
            'file_size' => $filePath ? (int) ($data['file_size'] ?? 0) : 0,
            'is_active' => $request->boolean('is_active'),
            'featured' => $request->boolean('featured'),
        ])->save();

        if ($oldFile && $oldFile !== $item->file_path) {
            Storage::disk('local')->delete($oldFile);
        }
    }

    /** POST /admin/media/upload-file: the PDF or video itself, stored on the private disk. */
    public function uploadFile(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:'.self::MAX_FILE_KB, 'mimetypes:'.implode(',', array_merge(MediaItem::BOOK_MIMES, MediaItem::VIDEO_MIMES))]]);
        $file = $request->file('file');
        $path = $file->store('media', 'local');

        return response()->json([
            'path' => $path,
            'name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'size' => $file->getSize(),
            'is_video' => str_starts_with((string) $file->getMimeType(), 'video/'),
        ]);
    }

    public function toggle(Request $request, MediaItem $medium)
    {
        $field = $request->input('field') === 'featured' ? 'featured' : 'is_active';
        $medium->update([$field => ! $medium->$field]);

        return back()->with('success', __('messages.admin.design_toggled', ['field' => $field === 'featured' ? __('messages.admin.fields.featured') : __('messages.admin.fields.active')]));
    }

    public function destroy(MediaItem $medium)
    {
        if ($medium->file_path) {
            Storage::disk('local')->delete($medium->file_path);
        }
        $medium->delete();

        return redirect()->route('admin.media.index')->with('success', __('messages.admin.media_deleted'));
    }

    /** Applies one action to many items (activate, deactivate, feature, unfeature, delete). */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate,deactivate,feature,unfeature,delete'],
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ]);
        $items = MediaItem::whereIn('id', $data['ids'])->get();
        foreach ($items as $item) {
            match ($data['action']) {
                'activate' => $item->update(['is_active' => true]),
                'deactivate' => $item->update(['is_active' => false]),
                'feature' => $item->update(['featured' => true]),
                'unfeature' => $item->update(['featured' => false]),
                'delete' => $this->destroy($item),
            };
        }

        return back()->with('success', __('messages.admin.bulk_done', ['count' => $items->count(), 'items' => __('messages.admin.nouns.media'), 'action' => __('messages.admin.actions.'.$data['action'])]));
    }
}
