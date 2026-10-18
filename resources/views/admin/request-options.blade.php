@extends('layouts.admin')
@section('title', 'Custom order form options')

@section('content')
<div x-data="{ editing: null, form: { name: '', hint: '', sort_order: {{ $groups->count() + 1 }}, is_active: true }, open(g) { this.editing = g ? g.id : 'new'; this.form = g ? { ...g, hint: g.hint || '' } : { name: '', hint: '', sort_order: {{ $groups->count() + 1 }}, is_active: true }; } }" @keydown.escape.window="editing = null">
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <p class="text-sm text-ink-muted">These are the select fields customers fill in on the custom order form, with their options. Inactive fields and options are hidden from the form; past orders keep their answers.</p>
        <a href="{{ route('admin.requests.index') }}" class="btn-ghost ml-auto"><x-icon name="arrow-left" size="14" /> Custom orders</a>
        <button @click="open(null)" class="btn-primary"><x-icon name="plus" size="15" /> New field</button>
    </div>

    <div class="grid gap-5 lg:grid-cols-2">
        @forelse($groups as $group)
            <section class="card p-5 {{ $group->is_active ? '' : 'opacity-70' }}">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg">{{ $group->sort_order }}. {{ $group->name }} @unless($group->is_active)<span class="badge badge-neutral">Inactive</span>@endunless</h2>
                        @if($group->hint)<p class="text-xs text-ink-faint">{{ $group->hint }}</p>@endif
                    </div>
                    <div class="flex items-center gap-2">
                        <button @click="open(@js($group->only('id', 'name', 'hint', 'sort_order', 'is_active')))" class="rounded-lg p-2 text-ink-faint hover:bg-surface-2 hover:text-ink" aria-label="Edit field"><x-icon name="pencil" size="15" /></button>
                        <x-delete-form :action="route('admin.request-options.groups.destroy', $group)" :item="'the field “'.$group->name.'”'" message="Its options are deleted too. Past orders keep the answers they already have." />
                    </div>
                </div>
                <ul class="space-y-1.5">
                    @foreach($group->options as $opt)
                        <li class="flex items-center gap-2 rounded-xl2 border border-line px-3 py-1.5 text-sm {{ $opt->is_active ? '' : 'opacity-60' }}">
                            <form method="POST" action="{{ route('admin.request-options.options.update', $opt) }}" class="flex min-w-0 flex-1 items-center gap-2">
                                @csrf @method('PUT')
                                <input name="name" value="{{ $opt->name }}" class="min-w-0 flex-1 bg-transparent outline-none focus:underline" aria-label="Option name">
                                <input type="number" name="sort_order" value="{{ $opt->sort_order }}" class="w-14 rounded-lg border border-line bg-transparent px-2 py-0.5 text-center text-xs" aria-label="Order">
                                <label class="flex items-center gap-1 text-xs text-ink-faint"><input type="checkbox" name="is_active" value="1" @checked($opt->is_active) class="accent-accent"> on</label>
                                <button class="text-xs text-accent hover:underline">Save</button>
                            </form>
                            <x-delete-form :action="route('admin.request-options.options.destroy', $opt)" :item="'the option “'.$opt->name.'”'" label="×" />
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('admin.request-options.options.store', $group) }}" class="mt-3 flex items-center gap-2">
                    @csrf
                    <input name="name" placeholder="New option…" required class="input !py-2 !text-sm">
                    <button class="btn-ghost !py-2 !text-xs"><x-icon name="plus" size="13" /> Add</button>
                </form>
            </section>
        @empty
            <p class="card p-10 text-center text-sm text-ink-muted">No fields yet. Add the first one.</p>
        @endforelse
    </div>

    <div x-cloak x-show="editing" x-transition.opacity class="fixed inset-0 z-[90] flex items-end justify-center bg-black/50 p-0 backdrop-blur-sm sm:items-center sm:p-6" @click.self="editing = null">
        <form :action="editing === 'new' ? @js(route('admin.request-options.groups.store')) : @js(url('admin/request-options/groups')) + '/' + editing" method="POST" class="w-full rounded-t-xl3 bg-surface p-6 shadow-lift sm:max-w-lg sm:rounded-xl3">
            @csrf
            <template x-if="editing !== 'new'"><input type="hidden" name="_method" value="PUT"></template>
            <div class="mb-4 flex items-center justify-between"><h3 class="text-xl" x-text="editing === 'new' ? 'New field' : 'Edit field'"></h3><button type="button" @click="editing = null" class="rounded-full p-2 text-ink-faint hover:bg-surface-2 hover:text-ink"><x-icon name="x" size="18" /></button></div>
            <div class="space-y-4">
                <x-field label="Field name" hint="Shown as the label of the select, e.g. Budget."><input name="name" x-model="form.name" required class="input"></x-field>
                <x-field label="Hint" hint="Optional help text under the field."><input name="hint" x-model="form.hint" class="input"></x-field>
                <x-field label="Sort order"><input type="number" name="sort_order" x-model="form.sort_order" class="input"></x-field>
                <label class="flex items-center justify-between text-sm"><span>Active (shown on the form)</span><input type="checkbox" name="is_active" value="1" x-model="form.is_active" class="h-5 w-5 accent-accent"></label>
                <div class="flex justify-end gap-2 pt-2"><button type="button" @click="editing = null" class="btn-ghost">Cancel</button><button class="btn-primary">Save</button></div>
            </div>
        </form>
    </div>
</div>
@endsection
