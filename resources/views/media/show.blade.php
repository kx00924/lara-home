@extends('layouts.app')
@section('title', $item->title)

@php
    $isVideo = $item->type === 'video';
    $fileUrl = route('media.file', [$type, $item]);
    $buyForm = auth()->check() ? route('checkout.media', [$type, $item]) : null;
    $loginUrl = route('login', ['next' => route('media.show', [$type, $item])]);
    $meta = array_filter([
        $item->category?->name,
        $item->author ? __('ui.media.by', ['author' => $item->author]) : null,
        $isVideo ? $item->duration_label : ($item->pages ? __('ui.media.pages', ['count' => $item->pages]) : null),
        compact_number($item->views).' '.__('ui.media.views'),
    ]);
@endphp

@section('content')
<div class="container-page pt-28">
    <nav class="mb-4 flex flex-wrap items-center gap-1 text-xs text-ink-faint">
        <a href="{{ route('home') }}" class="hover:text-ink">{{ __('ui.nav.home') }}</a><span>/</span>
        <a href="{{ route('media.index', $type) }}" class="hover:text-ink">{{ __('ui.media.'.$type) }}</a><span>/</span>
        @if($item->category)<a href="{{ route('media.index', ['type' => $type, 'category' => $item->category->slug]) }}" class="hover:text-ink">{{ $item->category->name }}</a><span>/</span>@endif
        <span class="text-ink">{{ $item->title }}</span>
    </nav>

    <div class="grid gap-10 lg:grid-cols-[1fr_360px]">
        <div class="min-w-0">
            {{-- Player / reader when unlocked, otherwise the cover with a lock --}}
            @if($unlocked && $item->has_file)
                @if($isVideo)
                    <video id="player" controls preload="metadata" playsinline controlsList="nodownload" class="aspect-video w-full rounded-xl3 bg-black shadow-lift" @if($item->cover_image) poster="{{ thumb($item->cover_image, 1200) }}" @endif src="{{ $fileUrl }}"></video>
                @else
                    <div id="reader" class="overflow-hidden rounded-xl3 border border-line bg-surface-2 shadow-soft">
                        <iframe src="{{ $fileUrl }}#toolbar=0&view=FitH" title="{{ $item->title }}" class="h-[75vh] w-full"></iframe>
                    </div>
                @endif
            @else
                <div class="relative overflow-hidden rounded-xl3 bg-surface-2 {{ $isVideo ? 'aspect-video' : 'aspect-[16/10]' }}">
                    @if($item->cover_image)<img src="{{ thumb($item->cover_image, 1400) }}" alt="{{ $item->title }}" class="h-full w-full object-cover" fetchpriority="high">@else<div class="flex h-full items-center justify-center text-ink-faint"><x-icon :name="$isVideo ? 'video' : 'book'" size="56" /></div>@endif
                    <div class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-black/40 text-white">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-white/15 backdrop-blur"><x-icon :name="$unlocked ? 'alert' : 'lock'" size="24" /></span>
                        <span class="text-sm font-medium">{{ $unlocked ? __('ui.media.file_missing') : __('ui.media.'.($isVideo ? 'locked_video' : 'locked_book')) }}</span>
                    </div>
                </div>
            @endif

            <p class="eyebrow mb-2 mt-8">{{ __('ui.media.'.$item->type) }}</p>
            <h1 class="text-4xl sm:text-5xl">{{ $item->title }}</h1>
            @if($item->summary)<p class="mt-4 text-lg text-ink-muted">{{ $item->summary }}</p>@endif
            <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-sm text-ink-muted">
                @foreach($meta as $m)<span class="inline-flex items-center gap-1.5">{{ $m }}</span>@endforeach
            </div>
            @if($item->description)<div class="mt-8 prose-soft"><h2 class="mb-3 text-2xl">{{ __('ui.media.about') }}</h2><p class="whitespace-pre-line">{{ $item->description }}</p></div>@endif
        </div>

        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="card p-6 shadow-soft">
                <div class="flex items-baseline justify-between"><span class="font-serif text-4xl">{{ price($item->price) }}</span>@if(!$item->is_free)<span class="text-xs text-ink-faint">one-time</span>@endif</div>
                <p class="mt-3 text-sm text-ink-muted">{{ $item->is_free ? __('ui.media.free_note') : __('ui.media.paid_note') }}</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach($isVideo ? [__('ui.media.perk_stream'), __('ui.media.perk_forever'), __('ui.media.perk_studio')] : [__('ui.media.perk_pdf'), __('ui.media.perk_any_device'), __('ui.media.perk_forever')] as $x)
                        <li class="flex items-center gap-2 text-ink-muted"><x-icon name="check" size="14" class="text-accent" /> {{ $x }}</li>
                    @endforeach
                </ul>
                <div class="mt-6 space-y-2">
                    @if($unlocked)
                        @if($item->has_file)
                            @if($isVideo)
                                <a href="#player" class="btn-primary w-full"><x-icon name="play" size="15" /> {{ __('ui.media.watch') }}</a>
                            @else
                                <a href="#reader" class="btn-primary w-full"><x-icon name="book" size="15" /> {{ __('ui.media.read') }}</a>
                                <a href="{{ $fileUrl }}?download=1" download data-no-loader class="btn-ghost w-full"><x-icon name="download" size="15" /> {{ __('ui.media.download') }} <span class="text-xs text-ink-faint">({{ $item->file_size_label }})</span></a>
                            @endif
                        @else
                            <p class="rounded-xl2 bg-amber-500/10 p-3 text-center text-xs text-amber-700 dark:text-amber-300">{{ __('ui.media.file_missing') }}</p>
                        @endif
                        @if(!$item->is_free)<p class="text-center text-xs text-ink-faint"><x-icon name="unlock" size="12" class="inline" /> {{ __('ui.media.owned') }}</p>@endif
                    @elseif($buyForm)
                        <form method="POST" action="{{ $buyForm }}">@csrf<button class="btn-primary w-full"><x-icon name="lock" /> {{ __('ui.media.unlock') }} · {{ price($item->price) }}</button></form>
                    @else
                        <a href="{{ $loginUrl }}" class="btn-primary w-full"><x-icon name="lock" /> {{ __('ui.media.signin') }}</a>
                    @endif
                </div>
            </div>
        </aside>
    </div>

    @if($related->count())
        <section class="mt-20">
            <div class="mb-8 flex items-end justify-between">
                <div><p class="eyebrow mb-2">{{ __('ui.media.'.$type) }}</p><h2 class="text-3xl sm:text-4xl">{{ __('ui.media.related') }}</h2></div>
                <a href="{{ route('media.index', $type) }}" class="btn-ghost hidden sm:inline-flex">{{ __('ui.home.viewall') }} <x-icon name="chevron-right" size="15" /></a>
            </div>
            <div class="grid gap-x-6 gap-y-10 {{ $isVideo ? 'sm:grid-cols-2 xl:grid-cols-4' : 'grid-cols-2 lg:grid-cols-4' }}">
                @foreach($related as $r)<x-media-card :item="$r" :owned="in_array($r->id, $owned)" />@endforeach
            </div>
        </section>
    @endif
</div>
@endsection
