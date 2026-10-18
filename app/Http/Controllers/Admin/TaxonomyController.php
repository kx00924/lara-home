<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Shared CRUD for the simple "name + image + order + active" lists: design
 * styles, room types, floor plans and image labels. Subclasses only name the
 * model, the route segment and the wording.
 */
abstract class TaxonomyController extends Controller
{
    use ListsRecords;

    /** @var class-string<Model> */
    protected string $model;

    /** Route segment, e.g. "categories" (routes are named admin.<kind>.*). */
    protected string $kind;

    /** Prefix of the messages.admin.* keys, e.g. "style". */
    protected string $messageKey;

    /** Key under messages.admin.nouns used by bulk messages. */
    protected string $noun;

    /** @var array{one: string, many: string, hint: string} */
    protected array $label;

    /** @var array{icon: bool, image: string, imageHint: string, imageRequired: bool} */
    protected array $fields = ['icon' => false, 'image' => 'Image', 'imageHint' => 'Shown on the landing page and in menus. Landscape works best.', 'imageRequired' => false];

    public function index(Request $request)
    {
        $list = $this->listOptions($request, ['name', 'sort_order', 'designs_count', 'is_active', 'created_at'], 'sort_order');
        $items = $this->model::withCount('designs')->when($request->query('q'), fn ($q, $s) => $q->where('name', 'like', "%$s%"))
            ->orderBy($list['sort'], $list['dir'])->orderBy('name')->paginate($list['perPage'])->withQueryString();

        return view('admin.taxonomy', [
            'kind' => $this->kind,
            'items' => $items,
            'label' => $this->label,
            'fields' => $this->fields,
            'q' => $request->query('q'),
        ] + $list);
    }

    public function store(Request $request)
    {
        $this->model::create($this->validated($request));

        return back()->with('success', __("messages.admin.{$this->messageKey}_created"));
    }

    public function update(Request $request, string $key)
    {
        $item = $this->find($key);
        $item->update($this->validated($request, $item->id));

        return back()->with('success', __("messages.admin.{$this->messageKey}_saved"));
    }

    public function destroy(string $key)
    {
        $item = $this->find($key);
        if ($item->designs()->exists()) {
            return back()->with('error', __("messages.admin.{$this->messageKey}_has_designs"));
        }
        $item->delete();

        return back()->with('success', __("messages.admin.{$this->messageKey}_deleted"));
    }

    /** Applies one action to many rows at once (activate, deactivate, delete). */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:activate,deactivate,delete'],
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ]);
        $items = $this->model::whereIn('id', $data['ids'])->get();
        $skipped = 0;
        foreach ($items as $item) {
            match ($data['action']) {
                'activate' => $item->update(['is_active' => true]),
                'deactivate' => $item->update(['is_active' => false]),
                'delete' => $item->designs()->exists() ? $skipped++ : $item->delete(),
            };
        }
        $done = $items->count() - $skipped;
        $message = __('messages.admin.bulk_done', ['count' => $done, 'items' => __("messages.admin.nouns.{$this->noun}"), 'action' => __('messages.admin.actions.'.$data['action'])]);

        return back()->with($skipped ? 'warning' : 'success', $message.($skipped ? __('messages.admin.bulk_taxonomy_kept', ['count' => $skipped]) : ''));
    }

    protected function find(string $slug): Model
    {
        return $this->model::where('slug', $slug)->firstOrFail();
    }

    /** @return array<string, mixed> */
    protected function validated(Request $request, ?int $id = null): array
    {
        $table = (new $this->model)->getTable();
        $rules = [
            'name' => ['required', 'string', 'max:80', Rule::unique($table, 'name')->ignore($id)],
            'description' => ['nullable', 'string'],
            'image' => [$this->fields['imageRequired'] ? 'required' : 'nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer'],
        ];
        if ($this->fields['icon']) {
            $rules['icon'] = ['nullable', 'string', 'max:40'];
        }
        $data = $request->validate($rules);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        if ($this->fields['icon']) {
            $data['icon'] = ($data['icon'] ?? '') ?: 'home';
        }

        return $data;
    }
}
