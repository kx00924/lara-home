<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RequestOption;
use App\Models\RequestOptionGroup;
use Illuminate\Http\Request;

/** The select fields of the custom order form and their options. */
class RequestOptionController extends Controller
{
    public function index()
    {
        return view('admin.request-options', ['groups' => RequestOptionGroup::with('options')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function storeGroup(Request $request)
    {
        RequestOptionGroup::create($this->groupData($request) + ['sort_order' => (int) RequestOptionGroup::max('sort_order') + 1]);

        return back()->with('success', __('messages.requests.group_created'));
    }

    public function updateGroup(Request $request, RequestOptionGroup $group)
    {
        $group->update($this->groupData($request));

        return back()->with('success', __('messages.requests.group_saved'));
    }

    public function destroyGroup(RequestOptionGroup $group)
    {
        $group->delete();

        return back()->with('success', __('messages.requests.group_deleted'));
    }

    public function storeOption(Request $request, RequestOptionGroup $group)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $group->options()->create(['name' => $data['name'], 'sort_order' => (int) $group->options()->max('sort_order') + 1, 'is_active' => true]);

        return back()->with('success', __('messages.requests.option_created'));
    }

    public function updateOption(Request $request, RequestOption $option)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'sort_order' => ['nullable', 'integer']]);
        $option->update(['name' => $data['name'], 'sort_order' => (int) ($data['sort_order'] ?? $option->sort_order), 'is_active' => $request->boolean('is_active')]);

        return back()->with('success', __('messages.requests.option_saved'));
    }

    public function destroyOption(RequestOption $option)
    {
        $option->delete();

        return back()->with('success', __('messages.requests.option_deleted'));
    }

    /** @return array<string, mixed> */
    private function groupData(Request $request): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'hint' => ['nullable', 'string', 'max:200'], 'sort_order' => ['nullable', 'integer']]);
        $out = ['name' => $data['name'], 'hint' => $data['hint'] ?? null, 'is_active' => $request->boolean('is_active')];
        if (isset($data['sort_order'])) {
            $out['sort_order'] = (int) $data['sort_order'];
        }

        return $out;
    }
}
