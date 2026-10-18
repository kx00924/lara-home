@extends('layouts.app')
@section('title', 'Checkout')

@php
    $isMedia = $item instanceof \App\Models\MediaItem;
    $cover = $isMedia ? $item->cover_image : $item->cover;
    $kindLabel = $isMedia ? __('ui.media.'.($item->type === 'video' ? 'video' : 'book')) : 'Design';
    $meta = $isMedia
        ? trim(($item->category?->name ?? '').($item->author ? ' · '.$item->author : ''), ' ·')
        : $item->category->name.' · '.$item->roomType->name;
    $perks = $isMedia
        ? ($item->type === 'video'
            ? [__('ui.media.perk_stream'), $item->duration_label ? $item->duration_label : __('ui.media.perk_hd'), __('ui.media.perk_forever'), __('ui.media.perk_studio')]
            : [__('ui.media.perk_pdf'), $item->pages ? __('ui.media.pages', ['count' => $item->pages]) : __('ui.media.perk_any_device'), __('ui.media.perk_forever'), __('ui.media.perk_studio')])
        : [$item->images()->count().' images, all angles', 'Designer notes per image', 'Full resolution', 'Lifetime access'];
@endphp

@section('content')
<div class="container-page max-w-4xl pt-28">
    <p class="eyebrow mb-2">{{ __('ui.checkout.title') }}</p>
    <h1 class="text-4xl">{{ __('ui.checkout.unlock') }} “{{ $item->title }}”</h1>
    <div class="mt-8 grid gap-6 md:grid-cols-[1fr_320px]">
        <div class="card overflow-hidden">
            <div class="{{ $isMedia && $item->type === 'book' ? 'aspect-[16/9] bg-surface-2' : 'aspect-[16/9]' }}">@if($cover)<img src="{{ thumb($cover, 1200) }}" alt="" class="h-full w-full {{ $isMedia && $item->type === 'book' ? 'object-contain' : 'object-cover' }}">@endif</div>
            <div class="p-6">
                <p class="text-xs uppercase tracking-wider text-ink-faint">{{ $kindLabel }}@if($meta) · {{ $meta }}@endif</p>
                <h2 class="mt-1 text-2xl">{{ $item->title }}</h2>
                <p class="mt-2 text-sm text-ink-muted">{{ $item->summary }}</p>
                <ul class="mt-4 grid gap-1 text-sm text-ink-muted sm:grid-cols-2">
                    @foreach($perks as $perk)<li>· {{ $perk }}</li>@endforeach
                </ul>
            </div>
        </div>
        <aside class="space-y-4">
            <div class="card p-6">
                <div class="flex justify-between text-sm"><span class="text-ink-muted">{{ $kindLabel }}</span><span>{{ price($order->amount) }}</span></div>
                <div class="flex justify-between text-sm"><span class="text-ink-muted">Tax</span><span>{{ $site['currencySymbol'] }}0</span></div>
                <div class="mt-3 flex justify-between border-t border-line pt-3 font-medium"><span>Total</span><span class="font-serif text-2xl">{{ price($order->amount) }}</span></div>
                @if($demo)
                    <form method="POST" action="{{ route('checkout.pay', $order) }}" class="mt-5 space-y-2">
                        @csrf
                        <button name="outcome" value="success" class="btn-primary w-full"><x-icon name="lock" size="15" /> {{ __('ui.checkout.pay') }} {{ price($order->amount) }}</button>
                        <button name="outcome" value="fail" class="btn-ghost w-full text-xs">Simulate a declined card</button>
                    </form>
                @endif
                <p class="mt-4 flex items-start gap-2 text-xs text-ink-faint"><x-icon name="shield" size="14" class="mt-0.5" /> Secure one-time purchase. No subscription.</p>
            </div>
            @if($demo)
                <div class="flex items-start gap-2 rounded-xl2 bg-amber-500/10 p-4 text-xs text-amber-700 dark:text-amber-300">
                    <x-icon name="info" size="14" class="mt-0.5" />
                    <span>Demo mode: no card details are collected and no money moves. Set STRIPE_SECRET in .env to take real payments.</span>
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection
