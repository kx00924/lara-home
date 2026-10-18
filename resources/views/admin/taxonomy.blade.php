@extends('layouts.admin')
@section('title', $label['many'])

@php
    $base = 'admin.'.$kind;
    $isLabel = $kind === 'labels';
    $empty = ['name' => '', 'description' => '', 'image' => '', 'icon' => 'home', 'sort_order' => $items->total() + 1, 'is_active' => true];
@endphp

@section('content')
{{-- Outer scope: row selection. Inner scope: the edit modal; `editing` holds the slug of the item being edited (routes bind by slug). --}}
<div x-data="bulkTable()">
{{-- `isNew` is a separate flag: a slug such as "new" must never be mistaken for "create a new item". --}}
<div x-data="{ editing: null, isNew: false, form: @js($empty), open(item) { this.isNew = !item; this.editing = item ? item.slug : '__new__'; this.form = item ? { ...item } : @js($empty); } }" @keydown.escape.window="editing = null">
    <p class="mb-5 text-sm text-ink-muted">{{ $label['hint'] }}</p>
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex min-w-[240px] flex-1 items-center gap-2 rounded-pill border border-line bg-surface px-4 py-2 sm:max-w-sm"><x-icon name="search" size="15" class="text-ink-faint" /><input name="q" value="{{ $q }}" placeholder="Search {{ strtolower($label['many']) }}…" class="w-full bg-transparent text-sm outline-none"></form>
        <x-admin.per-page :paginator="$items" />
        <button @click="open(null)" class="btn-primary ml-auto"><x-icon name="plus" size="15" /> New {{ $label['one'] }}</button>
    </div>

    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr>
                <th class="w-8"><input type="checkbox" :checked="allSelected" @change="toggleAll($event.target.checked)" class="accent-accent" aria-label="Select all"></th>
                <th class="w-12">No.</th>
                <x-admin.sort-th key="name" label="Name" :sort="$sort" :dir="$dir" />
                <th>Description</th>
                <x-admin.sort-th key="designs_count" label="Designs" :sort="$sort" :dir="$dir" />
                <x-admin.sort-th key="sort_order" label="Order" :sort="$sort" :dir="$dir" />
                <x-admin.sort-th key="is_active" label="Active" :sort="$sort" :dir="$dir" />
                <th></th>
            </tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr :class="selected.includes('{{ $item->id }}') ? 'bg-accent-soft/40' : ''">
                        <td><input type="checkbox" value="{{ $item->id }}" data-row-id="{{ $item->id }}" x-model="selected" class="accent-accent" aria-label="Select {{ $item->name }}"></td>
                        <td class="text-xs text-ink-faint">{{ $items->firstItem() + $loop->index }}</td>
                        <td><div class="flex items-center gap-3">
                            @if($item->image)
                                <button type="button" @click="$dispatch('open-image', { url: @js($item->image), title: @js($item->name) })" class="{{ $isLabel ? 'flex h-10 w-24 items-center justify-center rounded-lg bg-surface-2 p-1' : 'h-10 w-14 overflow-hidden rounded-lg' }} shrink-0 transition hover:ring-2 hover:ring-accent/50" aria-label="View image">
                                    <img src="{{ $isLabel ? $item->image : thumb($item->image, 120) }}" alt="" class="{{ $isLabel ? 'max-h-8 w-auto' : 'h-full w-full object-cover' }}">
                                </button>
                            @else<span class="h-10 w-14 rounded-lg bg-surface-2"></span>@endif
                            <div><p class="font-medium">{{ $item->name }}</p><p class="text-xs text-ink-faint">/{{ $item->slug }}</p></div>
                        </div></td>
                        <td class="max-w-md text-ink-muted"><p class="line-clamp-2 text-xs">{{ $item->description }}</p></td>
                        <td>{{ $item->designs_count }}</td>
                        <td>{{ $item->sort_order }}</td>
                        <td>
                            <form method="POST" action="{{ route($base.'.update', $item) }}">@csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $item->name }}"><input type="hidden" name="description" value="{{ $item->description }}"><input type="hidden" name="image" value="{{ $item->image }}"><input type="hidden" name="icon" value="{{ $item->icon ?? '' }}"><input type="hidden" name="sort_order" value="{{ $item->sort_order }}">
                                <x-toggle name="is_active" :checked="$item->is_active" submit :confirm="'“'.$item->name.'”'" />
                            </form>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-3">
                                <button @click="open(@js($item->only('slug', 'name', 'description', 'image', 'icon', 'sort_order', 'is_active')))" class="text-ink-faint hover:text-ink" aria-label="Edit"><x-icon name="pencil" size="15" /></button>
                                <x-delete-form :action="route($base.'.destroy', $item)" :item="'“'.$item->name.'”'" :message="$item->designs_count ? 'It still has '.$item->designs_count.' design(s), so the server will refuse until they are moved.' : 'This cannot be undone.'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-14 text-center text-sm text-ink-muted">Nothing here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.bulk-bar', ['action' => route($base.'.bulk'), 'actions' => ['activate' => 'Activate', 'deactivate' => 'Deactivate', 'delete' => 'Delete']])
    {{ $items->links() }}

    {{-- Modal --}}
    <div x-cloak x-show="editing" x-transition.opacity class="fixed inset-0 z-[90] flex items-end justify-center bg-black/50 p-0 backdrop-blur-sm sm:items-center sm:p-6" @click.self="editing = null">
        <form :action="isNew ? @js(route($base.'.store')) : @js(url('admin/'.$kind)) + '/' + encodeURIComponent(editing)" method="POST" class="max-h-[92vh] w-full overflow-y-auto rounded-t-xl3 bg-surface p-6 shadow-lift sm:max-w-lg sm:rounded-xl3">
            @csrf
            <template x-if="!isNew"><input type="hidden" name="_method" value="PUT"></template>
            <div class="mb-4 flex items-center justify-between"><h3 class="text-xl" x-text="isNew ? 'New {{ $label['one'] }}' : 'Edit {{ $label['one'] }}'"></h3><button type="button" @click="editing = null" class="rounded-full p-2 text-ink-faint hover:bg-surface-2 hover:text-ink"><x-icon name="x" size="18" /></button></div>
            <div class="space-y-4">
                <x-field label="Name"><input name="name" x-model="form.name" required class="input"></x-field>
                <x-field label="Description"><textarea name="description" x-model="form.description" class="input"></textarea></x-field>
                <x-image-input name="image" model="form.image" :label="$fields['image'].($fields['imageRequired'] ? ' *' : '')" :hint="$fields['imageHint']" />
                @if($isLabel)
                    <div class="rounded-xl2 bg-surface-2 p-4 text-center"><p class="label">Preview on a card</p><div class="relative mx-auto aspect-[4/3] w-48 overflow-hidden rounded-xl2 bg-ink/20"><template x-if="form.image"><img :src="form.image" alt="" class="absolute right-2 top-2 max-h-9 w-auto drop-shadow"></template></div></div>
                @endif
                <div class="grid grid-cols-2 gap-4">
                    <x-field label="Sort order"><input type="number" name="sort_order" x-model="form.sort_order" class="input"></x-field>
                    @if($fields['icon'])<x-field label="Icon name" hint="lucide icon id"><input name="icon" x-model="form.icon" class="input"></x-field>@endif
                </div>
                <label class="flex items-center justify-between text-sm"><span>Active</span><input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="h-5 w-5 accent-accent"></label>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="editing = null" class="btn-ghost">Cancel</button><button class="btn-primary">Save</button></div>
            </div>
        </form>
    </div>
</div>
</div>
@endsection
