@extends('layouts.admin')
@section('title', 'Designs')

@section('content')
<div x-data="bulkTable()">
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex min-w-[240px] flex-1 items-center gap-2 rounded-pill border border-line bg-surface px-4 py-2 sm:max-w-sm">
            <x-icon name="search" size="15" class="text-ink-faint" />
            <input name="q" value="{{ $q }}" placeholder="Search title, tags, designer…" class="w-full bg-transparent text-sm outline-none">
        </form>
        <x-admin.per-page :paginator="$designs" />
        <div class="ml-auto flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('admin.designs.recompute') }}">@csrf<button class="btn-ghost"><x-icon name="refresh" size="14" /> Recompute trending</button></form>
            <a href="{{ route('admin.designs.create') }}" class="btn-primary"><x-icon name="plus" size="15" /> New design</a>
        </div>
    </div>

    <div class="card overflow-x-auto">
        @if($designs->count())
            <table class="table-base">
                <thead><tr>
                    <th class="w-8"><input type="checkbox" :checked="allSelected" @change="toggleAll($event.target.checked)" class="accent-accent" aria-label="Select all"></th>
                    <th class="w-12">No.</th>
                    <x-admin.sort-th key="title" label="Design" :sort="$sort" :dir="$dir" />
                    <th>Style / Room</th>
                    <x-admin.sort-th key="price" label="Price" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="images_count" label="Images" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="views" label="Stats" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="published" label="Published" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="featured" label="Featured" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="created_at" label="Added" :sort="$sort" :dir="$dir" />
                </tr></thead>
                <tbody>
                    @foreach($designs as $d)
                        <tr class="hover:bg-surface-2/50" :class="selected.includes('{{ $d->id }}') ? 'bg-accent-soft/40' : ''">
                            <td><input type="checkbox" value="{{ $d->id }}" data-row-id="{{ $d->id }}" x-model="selected" class="accent-accent" aria-label="Select {{ $d->title }}"></td>
                            <td class="text-xs text-ink-faint">{{ $designs->firstItem() + $loop->index }}</td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <button type="button" @click="$dispatch('open-image', { url: @js($d->cover), title: @js($d->title) })" class="relative h-12 w-16 shrink-0 overflow-hidden rounded-lg bg-surface-2 transition hover:ring-2 hover:ring-accent/50" aria-label="View image">
                                        <img src="{{ thumb($d->cover, 160) }}" alt="" class="h-full w-full object-cover">
                                        @if($d->label?->image)<img src="{{ $d->label->image }}" alt="" class="absolute right-0.5 top-0.5 max-h-4 w-auto drop-shadow">@endif
                                    </button>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.designs.edit', $d) }}" class="block max-w-[260px] truncate font-medium hover:text-accent">{{ $d->title }}</a>
                                        <p class="text-xs text-ink-faint">{{ $d->designer }} · /{{ $d->slug }}</p>
                                        @if($d->label || $d->floorPlan)<p class="mt-0.5 flex flex-wrap gap-1 text-[10px] uppercase tracking-wider text-ink-faint">@if($d->label)<span class="badge badge-accent !text-[10px]">{{ $d->label->name }}</span>@endif @if($d->floorPlan)<span class="badge badge-neutral !text-[10px]">{{ $d->floorPlan->name }}</span>@endif</p>@endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-ink-muted">{{ $d->category?->name }}<br><span class="text-xs">{{ $d->roomType?->name }}</span></td>
                            <td>@if($d->is_free)<span class="badge badge-free">Free</span>@else{{ price($d->price) }}@endif</td>
                            <td>{{ $d->images_count }}</td>
                            <td class="text-xs text-ink-muted">{{ compact_number($d->views) }} views<br>{{ $d->purchases }} sold · {{ $d->likes }} likes</td>
                            <td><form method="POST" action="{{ route('admin.designs.toggle', $d) }}">@csrf @method('PATCH')<input type="hidden" name="field" value="published"><x-toggle name="on" :checked="$d->published" submit :confirm="'“'.$d->title.'”'" /></form></td>
                            <td><form method="POST" action="{{ route('admin.designs.toggle', $d) }}">@csrf @method('PATCH')<input type="hidden" name="field" value="featured"><button class="rounded-full p-1.5 {{ $d->featured ? 'text-amber-500' : 'text-ink-faint hover:text-ink' }}" aria-label="Toggle featured"><x-icon name="star" size="16" :fill="$d->featured ? 'currentColor' : 'none'" /></button></form></td>
                            <td>
                                <p class="text-xs text-ink-muted">{{ $d->created_at->format('M j, Y') }}</p>
                                <div class="mt-1 flex items-center justify-end gap-3 whitespace-nowrap">
                                    <a href="{{ route('designs.show', $d) }}" target="_blank" class="text-ink-faint hover:text-ink" aria-label="Open on site"><x-icon name="external" size="15" /></a>
                                    <a href="{{ route('admin.designs.edit', $d) }}" class="text-ink-faint hover:text-ink" aria-label="Edit"><x-icon name="pencil" size="15" /></a>
                                    <x-delete-form :action="route('admin.designs.destroy', $d)" :item="'“'.$d->title.'”'" message="Its images, likes and views are removed. Designs with paid orders are refused; unpublish those instead." />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="py-14 text-center text-sm text-ink-muted">No designs match.</p>
        @endif
    </div>
    @include('admin.partials.bulk-bar', ['action' => route('admin.designs.bulk'), 'actions' => ['publish' => 'Publish', 'unpublish' => 'Unpublish', 'feature' => 'Feature', 'unfeature' => 'Remove feature', 'delete' => 'Delete']])
    {{ $designs->links() }}
</div>
@endsection
