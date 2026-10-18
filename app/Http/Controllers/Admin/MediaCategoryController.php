<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Categories for books and for videos (one list per type). */
class MediaCategoryController extends Controller
{
    public function index(Request $request)
    {
        $type = in_array($request->query('type'), MediaCategory::TYPES, true) ? $request->query('type') : 'book';

        return view('admin.media-categories', [
            'type' => $type,
            'items' => MediaCategory::ofType($type)->withCount('items')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        MediaCategory::create($this->validated($request));

        return back()->with('success', __('messages.admin.media_category_created'));
    }

    public function update(Request $request, MediaCategory $mediaCategory)
    {
        $mediaCategory->update($this->validated($request, $mediaCategory));

        return back()->with('success', __('messages.admin.media_category_saved'));
    }

    public function destroy(MediaCategory $mediaCategory)
    {
        if ($mediaCategory->items()->exists()) {
            return back()->with('error', __('messages.admin.media_category_has_items'));
        }
        $mediaCategory->delete();

        return back()->with('success', __('messages.admin.media_category_deleted'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?MediaCategory $existing = null): array
    {
        $type = $existing?->type ?? $request->input('type', 'book');
        $data = $request->validate([
            'type' => [$existing ? 'nullable' : 'required', Rule::in(MediaCategory::TYPES)],
            'name' => ['required', 'string', 'max:80', Rule::unique('media_categories', 'name')->where('type', $type)->ignore($existing?->id)],
            'description' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ]);
        $data['type'] = $type;
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
