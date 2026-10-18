@extends('layouts.app')
@section('title', $title)

@php
    $url = fn (array $patch) => route('media.index', array_filter(array_merge(['type' => $type], request()->except('page'), $patch), fn ($v) => $v !== '' && $v !== null));
@endphp

@section('content')
<div class="container-page pt-28">
    <div class="mb-8 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <p class="eyebrow mb-2">{{ __('ui.media.'.$type) }}</p>
            <h1 class="text-4xl sm:text-5xl">{{ $title }}</h1>
            <p class="mt-2 text-sm text-ink-muted">{{ $items->total() }} {{ __('ui.media.results_'.$type) }} · {{ __('ui.media.'.$type.'_sub') }}</p>
        </div>
        <form method="GET" action="{{ route('media.index', $type) }}" class="flex w-full max-w-md items-center gap-2 rounded-pill border border-line bg-surface px-4 py-2">
            @foreach(request()->except(['q', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <x-icon name="search" class="text-ink-faint" />
            <input name="q" value="{{ $filters['q'] }}" placeholder="{{ __('ui.nav.search') }}" class="w-full bg-transparent text-sm outline-none">
            @if($filters['q'])<a href="{{ $url(['q' => '']) }}" class="text-ink-faint hover:text-ink" aria-label="Clear"><x-icon name="x" size="14" /></a>@endif
        </form>
    </div>

    <div class="mb-8 flex flex-wrap items-center gap-2">
        <a href="{{ $url(['category' => '']) }}" class="chip {{ $filters['category'] === '' ? 'chip-active' : '' }}">{{ __('ui.filters.all') }}</a>
        @foreach($categories as $c)<a href="{{ $url(['category' => $c->slug]) }}" class="chip {{ $filters['category'] === $c->slug ? 'chip-active' : '' }}">{{ $c->name }} <span class="opacity-60">{{ $c->items_count }}</span></a>@endforeach
        <span class="mx-1 hidden h-5 w-px bg-line sm:block"></span>
        @foreach([['free', __('ui.filters.free')], ['paid', __('ui.filters.paid')]] as [$v, $l])<a href="{{ $url(['price' => $filters['price'] === $v ? '' : $v]) }}" class="chip {{ $filters['price'] === $v ? 'chip-active' : '' }}">{{ $l }}</a>@endforeach
        <form method="GET" class="ml-auto inline-flex items-center gap-2 text-sm">
            @foreach(request()->except(['sort', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <span class="hidden text-ink-muted sm:inline">{{ __('ui.filters.sort') }}</span>
            <span class="relative">
                <select name="sort" onchange="this.form.submit()" class="input appearance-none !rounded-pill !py-2 !pr-9">
                    @foreach(\App\Http\Controllers\MediaController::SORTS as $s)<option value="{{ $s }}" @selected($filters['sort'] === $s)>{{ __('ui.sort.'.$s) }}</option>@endforeach
                </select>
                <x-icon name="chevron-down" size="14" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-faint" />
            </span>
        </form>
    </div>

    @if($items->count())
        <div class="grid gap-x-6 gap-y-10 {{ $kind === 'video' ? 'sm:grid-cols-2 xl:grid-cols-3' : 'grid-cols-2 lg:grid-cols-4' }}">
            @foreach($items as $item)<x-media-card :item="$item" :owned="in_array($item->id, $owned)" />@endforeach
        </div>
        {{ $items->links() }}
    @else
        <x-empty-state :icon="$kind === 'video' ? 'video' : 'book'" :title="__('ui.media.none')" text="Try another category or clear the search.">
            <a href="{{ route('media.index', $type) }}" class="btn-primary">{{ __('ui.filters.clear') }}</a>
        </x-empty-state>
    @endif
</div>
@endsection
