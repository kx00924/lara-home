<?php

namespace App\Http\Controllers;

use App\Models\DesignRequest;
use App\Models\DesignRequestFile;
use App\Models\FloorPlan;
use App\Models\RequestOptionGroup;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Custom design orders placed by signed-in customers: the order form, the
 * order page (submission + the admin's result) and the private files.
 */
class DesignRequestController extends Controller
{
    public const MAX_FILES = 10;

    public const MAX_FILE_KB = 10240;

    public function create(Request $request)
    {
        return view('requests.create', [
            'groups' => RequestOptionGroup::active()->with('activeOptions')->get(),
            'floorPlans' => FloorPlan::active()->get(),
            'number' => DesignRequest::nextNumberFor($request->user()),
        ]);
    }

    public function store(Request $request)
    {
        $groups = RequestOptionGroup::active()->with('activeOptions')->get();
        $rules = [
            'contact_id' => ['required', 'string', 'max:120'],
            'floor_plan_id' => ['nullable', 'exists:floor_plans,id'],
            'area_sqm' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'photos' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'photos.*' => ['image', 'max:'.self::MAX_FILE_KB],
            'furniture' => ['nullable', 'image', 'max:'.self::MAX_FILE_KB],
            'requirement_images' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'requirement_images.*' => ['image', 'max:'.self::MAX_FILE_KB],
            'options' => ['nullable', 'array'],
        ];
        foreach ($groups as $group) {
            $rules["options.{$group->id}"] = ['nullable', 'integer', 'in:'.($group->activeOptions->pluck('id')->implode(',') ?: '0')];
        }
        $data = $request->validate($rules, [], ['photos' => __('ui.requests.photos'), 'contact_id' => __('ui.requests.contact')]);

        $order = DB::transaction(function () use ($request, $data, $groups) {
            $order = DesignRequest::create([
                'user_id' => $request->user()->id,
                'number' => DesignRequest::nextNumberFor($request->user()),
                'contact_id' => $data['contact_id'],
                'floor_plan_id' => ($data['floor_plan_id'] ?? null) ?: null,
                'area_sqm' => ($data['area_sqm'] ?? null) ?: null,
                'notes' => $data['notes'] ?? null,
                'options' => collect($data['options'] ?? [])->only($groups->pluck('id')->all())->filter()->map(fn ($v) => (int) $v)->all(),
                'status' => 'new',
            ]);
            $this->storeFiles($order, 'photo', $request->file('photos', []));
            $this->storeFiles($order, 'furniture', array_filter([$request->file('furniture')]));
            $this->storeFiles($order, 'requirement', $request->file('requirement_images', []));

            return $order;
        });

        return redirect()->route('requests.show', $order)->with('success', __('messages.requests.created', ['number' => $order->number, 'contact' => $order->contact_id]));
    }

    public function show(Request $request, DesignRequest $designRequest)
    {
        $this->authorizeView($request, $designRequest);
        $designRequest->load(['files', 'floorPlan', 'user']);

        return view('requests.show', [
            'order' => $designRequest,
            'choices' => $designRequest->chosenOptions(),
        ]);
    }

    /** Streams one of the order's files (photos, references, results) to its owner or an admin. */
    public function file(Request $request, DesignRequest $designRequest, DesignRequestFile $file): BinaryFileResponse
    {
        $this->authorizeView($request, $designRequest);
        abort_unless($file->design_request_id === $designRequest->id && Storage::disk('local')->exists($file->path), 404);

        $response = response()->file(Storage::disk('local')->path($file->path), ['Content-Type' => $file->mime ?: 'application/octet-stream']);
        $response->setContentDisposition($request->boolean('download') ? 'attachment' : 'inline', $file->name);

        return $response;
    }

    private function authorizeView(Request $request, DesignRequest $order): void
    {
        abort_unless($order->user_id === $request->user()->id || $request->user()->isAdmin(), 403);
    }

    /** @param  array<int, UploadedFile>  $files */
    public static function storeFiles(DesignRequest $order, string $kind, array $files): void
    {
        $sort = (int) $order->files()->where('kind', $kind)->max('sort_order');
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $path = $file->store("requests/{$order->id}/{$kind}", 'local');
            $order->files()->create([
                'kind' => $kind,
                'path' => $path,
                'name' => $file->getClientOriginalName(),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
                'sort_order' => ++$sort,
            ]);
        }
    }
}
