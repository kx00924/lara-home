@props(['item', 'owned' => false])
@php
    $segment = \App\Http\Controllers\MediaController::segmentOf($item->type);
    $isVideo = $item->type === 'video';
@endphp
<a href="{{ route('media.show', [$segment, $item]) }}" class="group block animate-rise" aria-label="{{ $item->title }}">
    <div class="relative overflow-hidden rounded-card bg-surface-2 {{ $isVideo ? 'aspect-video' : 'aspect-[3/4]' }}">
        @if($item->cover_image)
            <img src="{{ thumb($item->cover_image, 700) }}" alt="{{ $item->title }}" loading="lazy" decoding="async" class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-[1.04]">
        @else
            <div class="flex h-full w-full items-center justify-center text-ink-faint"><x-icon :name="$isVideo ? 'video' : 'book'" size="40" /></div>
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-black/0 to-black/0 opacity-70 transition group-hover:opacity-90"></div>
        <div class="absolute left-3 top-3 flex gap-2">
            @if($item->is_free)<span class="badge badge-free">{{ __('ui.design.free') }}</span>
            @elseif($owned)<span class="badge badge-glass"><x-icon name="unlock" size="11" /> {{ __('ui.media.owned') }}</span>
            @else<span class="badge badge-glass"><x-icon name="lock" size="11" /> {{ price($item->price) }}</span>@endif
            @if($item->featured)<span class="badge badge-accent">Pick</span>@endif
        </div>
        @if($isVideo)
            <span class="absolute left-1/2 top-1/2 flex h-12 w-12 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-neutral-900 shadow-lift transition group-hover:scale-110"><x-icon name="play" size="20" /></span>
            @if($item->duration_label)<span class="absolute bottom-3 right-3 rounded-pill bg-black/60 px-2 py-0.5 text-[11px] font-medium text-white backdrop-blur">{{ $item->duration_label }}</span>@endif
        @elseif($item->pages)
            <span class="absolute bottom-3 right-3 rounded-pill bg-black/60 px-2 py-0.5 text-[11px] font-medium text-white backdrop-blur">{{ __('ui.media.pages', ['count' => $item->pages]) }}</span>
        @endif
    </div>
    <div class="mt-3 px-0.5">
        <p class="truncate text-[11px] font-medium uppercase tracking-wider text-ink-faint">{{ $item->category?->name ?? __('ui.media.'.$item->type) }}@if($item->author) · {{ $item->author }}@endif</p>
        <h3 class="mt-1 font-serif text-lg leading-tight">{{ $item->title }}</h3>
        @if($item->summary)<p class="mt-1 line-clamp-2 text-sm text-ink-muted">{{ $item->summary }}</p>@endif
    </div>
</a>
