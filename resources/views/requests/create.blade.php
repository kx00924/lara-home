@extends('layouts.app')
@section('title', __('ui.requests.title'))

@section('content')
<div class="container-page max-w-4xl pt-28" x-data="{ previews: {}, pick(key, files) { this.previews[key] = [...files].slice(0, {{ \App\Http\Controllers\DesignRequestController::MAX_FILES }}).map((f) => ({ name: f.name, url: URL.createObjectURL(f) })); } }">
    <p class="eyebrow mb-2">{{ __('ui.nav.order') }}</p>
    <h1 class="text-4xl sm:text-5xl">{{ __('ui.requests.title') }}</h1>
    <p class="mt-3 max-w-2xl text-ink-muted">{{ __('ui.requests.intro') }}</p>
    <p class="mt-2 text-sm text-ink-faint">{{ __('ui.requests.your_nth', ['number' => $number]) }}</p>

    @if($errors->any())
        <div class="mt-6 rounded-xl2 bg-red-500/10 p-4 text-sm text-red-600"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('requests.store') }}" enctype="multipart/form-data" class="mt-8 space-y-6">
        @csrf
        <section class="card space-y-4 p-6">
            <h2 class="text-xl">1 · {{ __('ui.requests.photos') }}</h2>
            <p class="text-sm text-ink-muted">{{ __('ui.requests.photos_hint') }}</p>
            <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl2 border-2 border-dashed border-line px-4 py-8 text-center transition hover:border-accent/60">
                <x-icon name="upload" size="24" class="mb-2 text-ink-faint" />
                <span class="text-sm font-medium">{{ __('ui.requests.pick_photos') }}</span>
                <span class="mt-1 text-xs text-ink-faint" x-text="previews.photos?.length ? previews.photos.length + ' ' + @js(__('ui.requests.selected')) : @js(__('ui.requests.none_selected'))"></span>
                <input type="file" name="photos[]" accept="image/*" multiple required class="hidden" @change="pick('photos', $event.target.files)">
            </label>
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-5" x-show="previews.photos?.length"><template x-for="p in previews.photos" :key="p.url"><img :src="p.url" :alt="p.name" class="aspect-square w-full rounded-lg object-cover"></template></div>
        </section>

        <section class="card space-y-4 p-6">
            <h2 class="text-xl">2 · {{ __('ui.requests.furniture') }}</h2>
            <p class="text-sm text-ink-muted">{{ __('ui.requests.furniture_hint') }}</p>
            <div class="flex flex-wrap items-center gap-4">
                <label class="btn-ghost cursor-pointer"><x-icon name="upload" size="15" /> {{ __('ui.requests.pick_one') }}<input type="file" name="furniture" accept="image/*" class="hidden" @change="pick('furniture', $event.target.files)"></label>
                <template x-if="previews.furniture?.length"><img :src="previews.furniture[0].url" alt="" class="h-20 w-28 rounded-lg object-cover"></template>
            </div>
        </section>

        <section class="card space-y-5 p-6">
            <h2 class="text-xl">3 · {{ __('ui.requests.requirements') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach($groups as $group)
                    <x-field :label="$group->name" :name="'options.'.$group->id" :hint="$group->hint">
                        <select name="options[{{ $group->id }}]" class="input">
                            <option value="">{{ __('ui.requests.choose') }}</option>
                            @foreach($group->activeOptions as $opt)<option value="{{ $opt->id }}" @selected(old('options.'.$group->id) == $opt->id)>{{ $opt->name }}</option>@endforeach
                        </select>
                    </x-field>
                @endforeach
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field :label="__('ui.requests.floor_plan')" name="floor_plan_id">
                    <select name="floor_plan_id" class="input"><option value="">{{ __('ui.requests.choose') }}</option>@foreach($floorPlans as $fp)<option value="{{ $fp->id }}" @selected(old('floor_plan_id') == $fp->id)>{{ $fp->name }}</option>@endforeach</select>
                </x-field>
                <x-field :label="__('ui.requests.area')" name="area_sqm"><input type="number" min="1" name="area_sqm" value="{{ old('area_sqm') }}" class="input" placeholder="100"></x-field>
            </div>
            <div>
                <p class="label">{{ __('ui.requests.requirement_images') }}</p>
                <p class="mb-2 text-xs text-ink-faint">{{ __('ui.requests.requirement_images_hint') }}</p>
                <div class="flex flex-wrap items-center gap-4">
                    <label class="btn-ghost cursor-pointer"><x-icon name="upload" size="15" /> {{ __('ui.requests.pick_images') }}<input type="file" name="requirement_images[]" accept="image/*" multiple class="hidden" @change="pick('requirement_images', $event.target.files)"></label>
                    <span class="text-xs text-ink-faint" x-text="previews.requirement_images?.length ? previews.requirement_images.length + ' ' + @js(__('ui.requests.selected')) : ''"></span>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-5" x-show="previews.requirement_images?.length"><template x-for="p in previews.requirement_images" :key="p.url"><img :src="p.url" :alt="p.name" class="aspect-square w-full rounded-lg object-cover"></template></div>
            </div>
            <x-field :label="__('ui.requests.notes')" name="notes" :hint="__('ui.requests.notes_hint')"><textarea name="notes" class="input min-h-[140px]">{{ old('notes') }}</textarea></x-field>
        </section>

        <section class="card space-y-4 p-6">
            <h2 class="text-xl">4 · {{ __('ui.requests.contact') }}</h2>
            <x-field :label="__('ui.requests.contact')" name="contact_id" :hint="__('ui.requests.contact_hint')"><input name="contact_id" value="{{ old('contact_id', auth()->user()->email) }}" class="input" required></x-field>
            <div class="flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-ink-muted">{{ __('ui.requests.submit_hint') }}</p>
                <button class="btn-primary"><x-icon name="arrow-right" size="15" /> {{ __('ui.requests.submit') }}</button>
            </div>
        </section>
    </form>
</div>
@endsection
