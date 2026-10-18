@extends('layouts.admin')
@section('title', 'Books & videos')

@section('content')
<div x-data="bulkTable()">
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex gap-1 rounded-pill bg-surface-2 p-1">
            @foreach(['' => 'All', 'book' => 'Books', 'video' => 'Videos'] as $t => $l)
                <a href="{{ route('admin.media.index', array_filter(['type' => $t, 'q' => $q])) }}" class="rounded-pill px-3 py-1.5 text-xs font-medium {{ $type === $t ? 'bg-surface shadow-soft' : 'text-ink-muted' }}">{{ $l }}</a>
            @endforeach
        </div>
        <form method="GET" class="flex min-w-[220px] flex-1 items-center gap-2 rounded-pill border border-line bg-surface px-4 py-2 sm:max-w-sm">
            @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
            <x-icon name="search" size="15" class="text-ink-faint" />
            <input name="q" value="{{ $q }}" placeholder="Search title, author…" class="w-full bg-transparent text-sm outline-none">
        </form>
        <x-admin.per-page :paginator="$items" />
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.media-categories.index') }}" class="btn-ghost"><x-icon name="layout-grid" size="14" /> Categories</a>
            <a href="{{ route('admin.media.create', ['type' => 'book']) }}" class="btn-ghost"><x-icon name="book" size="15" /> New book</a>
            <a href="{{ route('admin.media.create', ['type' => 'video']) }}" class="btn-primary"><x-icon name="video" size="15" /> New video</a>
        </div>
    </div>

    <div class="card overflow-x-auto">
        @if($items->count())
            <table class="table-base">
                <thead><tr>
                    <th class="w-8"><input type="checkbox" :checked="allSelected" @change="toggleAll($event.target.checked)" class="accent-accent" aria-label="Select all"></th>
                    <th class="w-12">No.</th>
                    <x-admin.sort-th key="title" label="Item" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="type" label="Type" :sort="$sort" :dir="$dir" />
                    <th>Category</th>
                    <x-admin.sort-th key="price" label="Price" :sort="$sort" :dir="$dir" />
                    <th>File</th>
                    <x-admin.sort-th key="views" label="Stats" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="is_active" label="Active" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="featured" label="Featured" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="created_at" label="Added" :sort="$sort" :dir="$dir" />
                </tr></thead>
                <tbody>
                    @foreach($items as $m)
                        <tr class="hover:bg-surface-2/50" :class="selected.includes('{{ $m->id }}') ? 'bg-accent-soft/40' : ''">
                            <td><input type="checkbox" value="{{ $m->id }}" data-row-id="{{ $m->id }}" x-model="selected" class="accent-accent" aria-label="Select {{ $m->title }}"></td>
                            <td class="text-xs text-ink-faint">{{ $items->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <button type="button" @if($m->cover_image) @click="$dispatch('open-image', { url: @js($m->cover_image), title: @js($m->title) })" @endif class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface-2 text-ink-faint transition hover:ring-2 hover:ring-accent/50" aria-label="View cover">
                                        @if($m->cover_image)<img src="{{ thumb($m->cover_image, 160) }}" alt="" class="h-full w-full object-cover">@else<x-icon :name="$m->type === 'video' ? 'video' : 'book'" size="18" />@endif
                                    </button>
                                    <div class="min-w-0"><a href="{{ route('admin.media.edit', $m) }}" class="block max-w-[260px] truncate font-medium hover:text-accent">{{ $m->title }}</a><p class="text-xs text-ink-faint">{{ $m->author ?: '—' }} · /{{ $m->slug }}</p></div>
                                </div>
                            </td>
                            <td><span class="badge {{ $m->type === 'video' ? 'badge-accent' : 'badge-neutral' }}"><x-icon :name="$m->type === 'video' ? 'video' : 'book'" size="11" /> {{ $m->type }}</span></td>
                            <td class="text-ink-muted">{{ $m->category?->name ?? '—' }}</td>
                            <td>@if($m->is_free)<span class="badge badge-free">Free</span>@else{{ price($m->price) }}@endif</td>
                            <td class="text-xs">@if($m->has_file)<span class="text-ink-muted">{{ $m->file_size_label }}</span><br><span class="text-ink-faint">{{ $m->type === 'video' ? ($m->duration_label ?? 'video') : ($m->pages ? $m->pages.' pages' : 'PDF') }}</span>@else<span class="badge badge-warn">No file</span>@endif</td>
                            <td class="text-xs text-ink-muted">{{ compact_number($m->views) }} views<br>{{ $m->purchases }} sold</td>
                            <td><form method="POST" action="{{ route('admin.media.toggle', $m) }}">@csrf @method('PATCH')<input type="hidden" name="field" value="is_active"><x-toggle name="on" :checked="$m->is_active" submit :confirm="'“'.$m->title.'”'" /></form></td>
                            <td><form method="POST" action="{{ route('admin.media.toggle', $m) }}">@csrf @method('PATCH')<input type="hidden" name="field" value="featured"><button class="rounded-full p-1.5 {{ $m->featured ? 'text-amber-500' : 'text-ink-faint hover:text-ink' }}" aria-label="Toggle featured"><x-icon name="star" size="16" :fill="$m->featured ? 'currentColor' : 'none'" /></button></form></td>
                            <td>
                                <p class="text-xs text-ink-muted">{{ $m->created_at->format('M j, Y') }}</p>
                                <div class="mt-1 flex items-center justify-end gap-3 whitespace-nowrap">
                                    <a href="{{ route('media.show', [\App\Http\Controllers\MediaController::segmentOf($m->type), $m]) }}" target="_blank" class="text-ink-faint hover:text-ink" aria-label="Open on site"><x-icon name="external" size="15" /></a>
                                    <a href="{{ route('admin.media.edit', $m) }}" class="text-ink-faint hover:text-ink" aria-label="Edit"><x-icon name="pencil" size="15" /></a>
                                    <x-delete-form :action="route('admin.media.destroy', $m)" :item="'“'.$m->title.'”'" message="The uploaded file is deleted too. Customers who bought it lose access. This cannot be undone." />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="py-14 text-center text-sm text-ink-muted">No books or videos yet. Add one with the buttons above.</p>
        @endif
    </div>
    @include('admin.partials.bulk-bar', ['action' => route('admin.media.bulk'), 'actions' => ['activate' => 'Activate', 'deactivate' => 'Deactivate', 'feature' => 'Feature', 'unfeature' => 'Remove feature', 'delete' => 'Delete']])
    {{ $items->links() }}
</div>
@endsection
