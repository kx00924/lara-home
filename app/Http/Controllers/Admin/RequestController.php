<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ListsRecords;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DesignRequestController;
use App\Models\DesignRequest;
use App\Models\DesignRequestFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Admin side of custom design orders: list, review a submission, post the result. */
class RequestController extends Controller
{
    use ListsRecords;

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), DesignRequest::STATUSES, true) ? $request->query('status') : '';
        $list = $this->listOptions($request, ['id', 'status', 'created_at', 'completed_at', 'area_sqm'], 'created_at', 'desc');
        $orders = DesignRequest::with(['user', 'floorPlan'])->withCount('files')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->search($request->query('q'))
            ->orderBy($list['sort'], $list['dir'])->orderByDesc('id')
            ->paginate($list['perPage'])->withQueryString();

        return view('admin.requests.index', [
            'orders' => $orders,
            'status' => $status,
            'statuses' => DesignRequest::STATUSES,
            'counts' => DesignRequest::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->all(),
            'q' => $request->query('q'),
        ] + $list);
    }

    public function show(DesignRequest $designRequest)
    {
        $designRequest->load(['files', 'floorPlan', 'user']);

        return view('admin.requests.show', [
            'order' => $designRequest,
            'choices' => $designRequest->chosenOptions(),
            'statuses' => DesignRequest::STATUSES,
            'customerOrders' => DesignRequest::where('user_id', $designRequest->user_id)->count(),
        ]);
    }

    /** Status, result note and result files in one save. */
    public function update(Request $request, DesignRequest $designRequest)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(DesignRequest::STATUSES)],
            'result_note' => ['nullable', 'string', 'max:10000'],
            'result_files' => ['nullable', 'array', 'max:20'],
            'result_files.*' => ['file', 'max:51200', 'mimes:jpg,jpeg,png,webp,gif,pdf,zip'],
        ]);
        $designRequest->update([
            'status' => $data['status'],
            'result_note' => $data['result_note'] ?? null,
            'completed_at' => $data['status'] === 'completed' ? ($designRequest->completed_at ?? now()) : null,
        ]);
        DesignRequestController::storeFiles($designRequest, 'result', $request->file('result_files', []));

        return redirect()->route('admin.requests.show', $designRequest)->with('success', __('messages.requests.updated'));
    }

    public function destroyFile(DesignRequest $designRequest, DesignRequestFile $file)
    {
        abort_unless($file->design_request_id === $designRequest->id, 404);
        Storage::disk('local')->delete($file->path);
        $file->delete();

        return back()->with('success', __('messages.requests.file_deleted'));
    }

    public function destroy(DesignRequest $designRequest)
    {
        Storage::disk('local')->deleteDirectory("requests/{$designRequest->id}");
        $designRequest->delete();

        return redirect()->route('admin.requests.index')->with('success', __('messages.requests.deleted'));
    }

    /** Sets a status on many orders, or deletes them. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_merge(DesignRequest::STATUSES, ['delete']))],
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ]);
        $orders = DesignRequest::whereIn('id', $data['ids'])->get();
        foreach ($orders as $order) {
            if ($data['action'] === 'delete') {
                Storage::disk('local')->deleteDirectory("requests/{$order->id}");
                $order->delete();
            } else {
                $order->update(['status' => $data['action'], 'completed_at' => $data['action'] === 'completed' ? ($order->completed_at ?? now()) : null]);
            }
        }
        $action = $data['action'] === 'delete' ? __('messages.admin.actions.delete') : __('messages.requests.marked', ['status' => __('ui.requests.status.'.$data['action'])]);

        return back()->with('success', __('messages.admin.bulk_done', ['count' => $orders->count(), 'items' => __('messages.admin.nouns.requests'), 'action' => $action]));
    }
}
