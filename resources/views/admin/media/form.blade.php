@extends('layouts.admin')
@section('title', $item->exists ? 'Edit '.$item->type : 'New '.$item->type)

@php
    $file = old('file_path', $item->file_path) ? ['path' => old('file_path', $item->file_path), 'name' => old('file_name', $item->file_name), 'mime' => old('file_mime', $item->file_mime), 'size' => (int) old('file_size', $item->file_size)] : null;
@endphp

@section('content')
<form method="POST" action="{{ $item->exists ? route('admin.media.update', $item) : route('admin.media.store') }}" class="space-y-6"
      x-data="{ type: @js(old('type', $item->type)), cover: @js(old('cover_image', $item->cover_image ?? '')), file: @js($file), ...mediaFileUpload(@js(route('admin.media.upload-file'))),
                sizeLabel(b) { return b >= 1048576 ? (b / 1048576).toFixed(b >= 10485760 ? 0 : 1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; },
                async pick(files) { if (!files?.length) return; try { this.file = await this.send(files[0]); } catch (e) { $dispatch('toast', { message: e.message, type: 'error' }); } } }">
    @csrf
    @if($item->exists) @method('PUT') @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.media.index') }}" class="btn-ghost"><x-icon name="arrow-left" size="15" /> Books & videos</a>
        <div class="flex items-center gap-2">
            @if($item->exists)<a href="{{ route('media.show', [\App\Http\Controllers\MediaController::segmentOf($item->type), $item]) }}" target="_blank" class="btn-ghost"><x-icon name="external" size="14" /> Preview</a>@endif
            <button class="btn-primary" :disabled="busy"><x-icon name="save" size="15" /> {{ $item->exists ? 'Save changes' : 'Create' }}</button>
        </div>
    </div>

    @if($errors->any())
        <div class="rounded-xl2 bg-red-500/10 p-4 text-sm text-red-600"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
        <div class="space-y-6">
            <section class="card space-y-4 p-6">
                <h2 class="text-xl">Details</h2>
                <div>
                    <p class="label">Type</p>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach(['book' => ['book', 'Book (PDF)'], 'video' => ['video', 'Video (uploaded file)']] as $t => [$icon, $l])
                            <label class="chip cursor-pointer justify-center !py-2.5" :class="type === '{{ $t }}' ? 'chip-active' : ''"><input type="radio" name="type" value="{{ $t }}" x-model="type" class="sr-only"><x-icon :name="$icon" size="14" /> {{ $l }}</label>
                        @endforeach
                    </div>
                </div>
                <x-field label="Title" name="title"><input name="title" value="{{ old('title', $item->title) }}" class="input" required></x-field>
                <x-field label="Summary" name="summary" hint="One line shown on cards."><input name="summary" value="{{ old('summary', $item->summary) }}" class="input"></x-field>
                <x-field label="Description" name="description"><textarea name="description" class="input min-h-[140px]">{{ old('description', $item->description) }}</textarea></x-field>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-field label="Category" name="media_category_id">
                        <select name="media_category_id" class="input">
                            <option value="">— None —</option>
                            @foreach(['book', 'video'] as $t)
                                <template x-if="type === '{{ $t }}'">
                                    <optgroup label="{{ ucfirst($t) }} categories">
                                        @foreach($categories[$t] ?? [] as $c)<option value="{{ $c->id }}" @selected(old('media_category_id', $item->media_category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                                    </optgroup>
                                </template>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field label="Author / creator" name="author"><input name="author" value="{{ old('author', $item->author) }}" class="input"></x-field>
                    <div x-show="type === 'book'"><x-field label="Pages" name="pages"><input type="number" min="0" name="pages" value="{{ old('pages', $item->pages) }}" class="input"></x-field></div>
                    <div x-show="type === 'video'" x-cloak><x-field label="Duration (minutes)" name="duration_minutes"><input type="number" min="0" step="0.5" name="duration_minutes" value="{{ old('duration_minutes', $item->duration_seconds ? round($item->duration_seconds / 60, 1) : '') }}" class="input"></x-field></div>
                </div>
            </section>

            <section class="card p-6">
                <div class="mb-4">
                    <h2 class="text-xl">File</h2>
                    <p class="text-sm text-ink-muted">The PDF (or EPUB) for a book, or the video file (MP4, WebM or MOV) for a video, up to 1 GB. It is stored privately and only opened by customers who unlocked the item.</p>
                </div>
                <input type="hidden" name="file_path" :value="file?.path || ''">
                <input type="hidden" name="file_name" :value="file?.name || ''">
                <input type="hidden" name="file_mime" :value="file?.mime || ''">
                <input type="hidden" name="file_size" :value="file?.size || 0">
                <div class="flex flex-wrap items-center gap-4">
                    <label class="btn-ghost cursor-pointer" :class="busy ? 'pointer-events-none opacity-60' : ''">
                        <x-icon name="upload" size="15" /> <span x-text="busy ? 'Uploading… ' + percent + '%' : (file ? 'Replace file' : 'Upload file')"></span>
                        <input type="file" class="hidden" :accept="type === 'video' ? 'video/mp4,video/webm,video/quicktime' : 'application/pdf,application/epub+zip'" @change="pick($event.target.files); $event.target.value = ''">
                    </label>
                    <template x-if="file">
                        <div class="flex min-w-0 items-center gap-3 text-sm">
                            <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-surface-2 text-ink-muted"><x-icon name="file" size="18" /></span>
                            <div class="min-w-0"><p class="truncate font-medium" x-text="file.name"></p><p class="text-xs text-ink-faint" x-text="(file.mime || '') + ' · ' + sizeLabel(file.size)"></p></div>
                            <button type="button" @click="file = null" class="text-xs text-ink-faint hover:text-red-500">Remove</button>
                        </div>
                    </template>
                    <p x-show="!file && !busy" class="text-sm text-ink-faint">No file yet. The item can be saved, but customers see “not available yet” until a file is uploaded.</p>
                </div>
                <div x-show="busy" x-cloak class="mt-4 h-2 overflow-hidden rounded-full bg-surface-2"><div class="h-full rounded-full bg-accent transition-all" :style="`width:${percent}%`"></div></div>
            </section>
        </div>

        <aside class="space-y-6">
            <section class="card space-y-4 p-6">
                <h2 class="text-xl">Pricing & visibility</h2>
                <x-field label="Price" name="price" hint="0 makes it free for everyone.">
                    <div class="flex items-center gap-2"><span class="text-ink-muted">{{ $site['currencySymbol'] }}</span><input type="number" min="0" step="1" name="price" value="{{ old('price', (int) $item->price) }}" class="input"></div>
                </x-field>
                <div class="flex items-center justify-between"><span class="text-sm">Active (visible to customers)</span><x-toggle name="is_active" :checked="old('is_active', $item->is_active)" /></div>
                <div class="flex items-center justify-between"><span class="text-sm">Featured</span><x-toggle name="featured" :checked="old('featured', $item->featured)" /></div>
            </section>
            <section class="card p-6">
                <h2 class="mb-3 text-xl">Cover</h2>
                <div class="overflow-hidden rounded-xl2 bg-surface-2" :class="type === 'video' ? 'aspect-video' : 'aspect-[3/4]'"><template x-if="cover"><img :src="cover" alt="" class="h-full w-full object-cover"></template></div>
                <x-image-input name="cover_image" model="cover" label="Cover image" hint="Portrait for books, landscape for videos." class="mt-3" />
            </section>
        </aside>
    </div>
</form>
@endsection
