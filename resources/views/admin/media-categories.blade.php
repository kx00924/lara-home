@extends('layouts.admin')
@section('title', 'Media categories')

@php $empty = ['id' => null, 'name' => '', 'description' => '', 'sort_order' => $items->count() + 1, 'is_active' => true]; @endphp

@section('content')
<div x-data="{ editing: null, form: @js($empty), open(item) { this.editing = item ? item.id : 'new'; this.form = item ? { ...item } : @js($empty); } }" @keydown.escape.window="editing = null">
    <p class="mb-5 text-sm text-ink-muted">Books and videos each have their own categories. Customers filter the Books and Videos pages by them.</p>
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex gap-1 rounded-pill bg-surface-2 p-1">
            @foreach(['book' => 'Book categories', 'video' => 'Video categories'] as $t => $l)
                <a href="{{ route('admin.media-categories.index', ['type' => $t]) }}" class="rounded-pill px-3 py-1.5 text-xs font-medium {{ $type === $t ? 'bg-surface shadow-soft' : 'text-ink-muted' }}">{{ $l }}</a>
            @endforeach
        </div>
        <a href="{{ route('admin.media.index') }}" class="btn-ghost ml-auto"><x-icon name="arrow-left" size="14" /> Books & videos</a>
        <button @click="open(null)" class="btn-primary"><x-icon name="plus" size="15" /> New {{ $type }} category</button>
    </div>

    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th class="w-12">No.</th><th>Name</th><th>Description</th><th>Items</th><th>Order</th><th>Active</th><th></th></tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td class="text-xs text-ink-faint">{{ $loop->iteration }}</td>
                        <td><p class="font-medium">{{ $item->name }}</p><p class="text-xs text-ink-faint">/{{ $item->slug }}</p></td>
                        <td class="max-w-md text-ink-muted"><p class="line-clamp-2 text-xs">{{ $item->description }}</p></td>
                        <td>{{ $item->items_count }}</td>
                        <td>{{ $item->sort_order }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.media-categories.update', $item) }}">@csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $item->name }}"><input type="hidden" name="description" value="{{ $item->description }}"><input type="hidden" name="sort_order" value="{{ $item->sort_order }}">
                                <x-toggle name="is_active" :checked="$item->is_active" submit :confirm="'“'.$item->name.'”'" />
                            </form>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-3">
                                <button @click="open(@js($item->only('id', 'name', 'description', 'sort_order', 'is_active')))" class="text-ink-faint hover:text-ink" aria-label="Edit"><x-icon name="pencil" size="15" /></button>
                                <x-delete-form :action="route('admin.media-categories.destroy', $item)" :item="'“'.$item->name.'”'" :message="$item->items_count ? 'It still has '.$item->items_count.' item(s), so the server will refuse until they are moved.' : 'This cannot be undone.'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-14 text-center text-sm text-ink-muted">No {{ $type }} categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div x-cloak x-show="editing" x-transition.opacity class="fixed inset-0 z-[90] flex items-end justify-center bg-black/50 p-0 backdrop-blur-sm sm:items-center sm:p-6" @click.self="editing = null">
        <form :action="editing === 'new' ? @js(route('admin.media-categories.store')) : @js(url('admin/media-categories')) + '/' + editing" method="POST" class="w-full rounded-t-xl3 bg-surface p-6 shadow-lift sm:max-w-lg sm:rounded-xl3">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">
            <template x-if="editing !== 'new'"><input type="hidden" name="_method" value="PUT"></template>
            <div class="mb-4 flex items-center justify-between"><h3 class="text-xl" x-text="editing === 'new' ? 'New {{ $type }} category' : 'Edit category'"></h3><button type="button" @click="editing = null" class="rounded-full p-2 text-ink-faint hover:bg-surface-2 hover:text-ink"><x-icon name="x" size="18" /></button></div>
            <div class="space-y-4">
                <x-field label="Name"><input name="name" x-model="form.name" required class="input"></x-field>
                <x-field label="Description"><textarea name="description" x-model="form.description" class="input"></textarea></x-field>
                <x-field label="Sort order"><input type="number" name="sort_order" x-model="form.sort_order" class="input"></x-field>
                <label class="flex items-center justify-between text-sm"><span>Active</span><input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="h-5 w-5 accent-accent"></label>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="editing = null" class="btn-ghost">Cancel</button><button class="btn-primary">Save</button></div>
            </div>
        </form>
    </div>
</div>
@endsection
