@extends('layouts.admin')
@section('title', 'Custom order #'.$order->id)

@php
    $badge = ['new' => 'badge-accent', 'in_review' => 'badge-warn', 'completed' => 'badge-free', 'cancelled' => 'badge-neutral'][$order->status];
    $fileUrl = fn ($f, $download = false) => route('requests.file', [$order, $f] + ($download ? ['download' => 1] : []));
@endphp

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.requests.index') }}" class="btn-ghost"><x-icon name="arrow-left" size="15" /> All custom orders</a>
        <span class="badge {{ $badge }}">{{ __('ui.requests.status.'.$order->status) }}</span>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
        <div class="space-y-6">
            <section class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-xl">{{ $order->user?->name ?? 'Deleted customer' }}</h2>
                        <p class="text-sm text-ink-muted">{{ $order->user?->email }} · this customer's order #{{ $order->number }} of {{ $customerOrders }}</p>
                    </div>
                    <div class="text-right text-sm"><p class="text-ink-faint">Submitted</p><p class="font-medium">{{ $order->created_at->format('M j, Y H:i') }}</p></div>
                </div>
                <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-xl2 bg-surface-2 p-3"><dt class="text-xs uppercase tracking-wider text-ink-faint">Contact ID</dt><dd class="mt-1 font-medium">{{ $order->contact_id }}</dd></div>
                    <div class="rounded-xl2 bg-surface-2 p-3"><dt class="text-xs uppercase tracking-wider text-ink-faint">Floor plan</dt><dd class="mt-1 font-medium">{{ $order->floorPlan?->name ?? '—' }}</dd></div>
                    <div class="rounded-xl2 bg-surface-2 p-3"><dt class="text-xs uppercase tracking-wider text-ink-faint">Floor area</dt><dd class="mt-1 font-medium">{{ $order->area_sqm ? $order->area_sqm.' m²' : '—' }}</dd></div>
                    @foreach($choices as $group => $value)
                        <div class="rounded-xl2 bg-surface-2 p-3"><dt class="text-xs uppercase tracking-wider text-ink-faint">{{ $group }}</dt><dd class="mt-1 font-medium">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                @if($order->notes)<div class="mt-5"><p class="label">Notes from the customer</p><p class="whitespace-pre-line text-sm text-ink-muted">{{ $order->notes }}</p></div>@endif
            </section>

            @foreach([['photo', 'Photos of the home'], ['furniture', 'Furniture layout'], ['requirement', 'Reference images']] as [$kind, $title])
                <section class="card p-6">
                    <h2 class="mb-4 text-xl">{{ $title }} <span class="text-sm font-normal text-ink-faint">({{ $order->filesOfKind($kind)->count() }})</span></h2>
                    @if($order->filesOfKind($kind)->count())
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 lg:grid-cols-6">
                            @foreach($order->filesOfKind($kind) as $f)
                                <div class="group relative aspect-square overflow-hidden rounded-lg bg-surface-2">
                                    <button type="button" @click="$dispatch('open-image', { url: @js($fileUrl($f)), title: @js($f->name) })" class="block h-full w-full"><img src="{{ $fileUrl($f) }}" alt="{{ $f->name }}" loading="lazy" class="h-full w-full object-cover"></button>
                                    <a href="{{ $fileUrl($f, true) }}" download data-no-loader class="absolute bottom-1 right-1 rounded-md bg-black/60 p-1 text-white opacity-0 transition group-hover:opacity-100" aria-label="Download"><x-icon name="download" size="13" /></a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-ink-faint">None provided.</p>
                    @endif
                </section>
            @endforeach
        </div>

        <aside class="space-y-6">
            <form method="POST" action="{{ route('admin.requests.update', $order) }}" enctype="multipart/form-data" class="card space-y-4 p-6">
                @csrf @method('PUT')
                <h2 class="text-xl">Result for the customer</h2>
                <p class="text-sm text-ink-muted">Set the status to <strong>Completed</strong> to publish the note and files in the customer's My Studio.</p>
                <x-field label="Status" name="status">
                    <select name="status" class="input">@foreach($statuses as $s)<option value="{{ $s }}" @selected(old('status', $order->status) === $s)>{{ __('ui.requests.status.'.$s) }}</option>@endforeach</select>
                </x-field>
                <x-field label="Result note" name="result_note" hint="Shown to the customer when completed."><textarea name="result_note" class="input min-h-[140px]">{{ old('result_note', $order->result_note) }}</textarea></x-field>
                <div>
                    <p class="label">Result files</p>
                    <p class="mb-2 text-xs text-ink-faint">Images, PDFs or zips, up to 50 MB each. Added to the files already attached below.</p>
                    <input type="file" name="result_files[]" multiple accept="image/*,.pdf,.zip" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-pill file:border-0 file:bg-surface-2 file:px-4 file:py-2 file:text-sm file:font-medium file:text-ink hover:file:bg-surface">
                </div>
                <button class="btn-primary w-full"><x-icon name="save" size="15" /> Save result</button>
                @if($order->completed_at)<p class="text-center text-xs text-ink-faint">Completed {{ $order->completed_at->format('M j, Y H:i') }}</p>@endif
            </form>

            @if($order->filesOfKind('result')->count())
                <section class="card p-6">
                    <h2 class="mb-4 text-xl">Attached result files</h2>
                    <ul class="space-y-2">
                        @foreach($order->filesOfKind('result') as $f)
                            <li class="flex items-center gap-3 rounded-xl2 border border-line p-2">
                                @if($f->is_image)<button type="button" @click="$dispatch('open-image', { url: @js($fileUrl($f)), title: @js($f->name) })" class="h-12 w-16 shrink-0 overflow-hidden rounded-lg"><img src="{{ $fileUrl($f) }}" alt="" class="h-full w-full object-cover"></button>@else<span class="grid h-12 w-16 shrink-0 place-items-center rounded-lg bg-surface-2 text-ink-faint"><x-icon name="file" size="18" /></span>@endif
                                <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium">{{ $f->name }}</p><p class="text-xs text-ink-faint">{{ number_format($f->size / 1024) }} KB</p></div>
                                <a href="{{ $fileUrl($f, true) }}" download data-no-loader class="text-ink-faint hover:text-ink" aria-label="Download"><x-icon name="download" size="15" /></a>
                                <x-delete-form :action="route('admin.requests.files.destroy', [$order, $f])" :item="$f->name" message="The file is removed from the result. This cannot be undone." label="Remove" />
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
    </div>
</div>
@endsection
