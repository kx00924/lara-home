@extends('layouts.app')
@section('title', __('ui.requests.number', ['number' => $order->number]))

@php
    $badge = ['new' => 'badge-accent', 'in_review' => 'badge-warn', 'completed' => 'badge-free', 'cancelled' => 'badge-neutral'][$order->status];
    $fileUrl = fn ($f, $download = false) => route('requests.file', [$order, $f] + ($download ? ['download' => 1] : []));
@endphp

@section('content')
<div class="container-page max-w-5xl pt-28">
    <nav class="mb-4 flex flex-wrap items-center gap-1 text-xs text-ink-faint">
        <a href="{{ route('dashboard', ['tab' => 'requests']) }}" class="hover:text-ink">{{ __('ui.dash.title') }}</a><span>/</span><span class="text-ink">{{ __('ui.requests.number', ['number' => $order->number]) }}</span>
    </nav>
    <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <p class="eyebrow mb-2">{{ __('ui.nav.order') }}</p>
            <h1 class="text-4xl">{{ __('ui.requests.number', ['number' => $order->number]) }}</h1>
            <p class="mt-2 text-sm text-ink-muted">{{ __('ui.requests.submitted') }} {{ $order->created_at->format('M j, Y') }} · {{ __('ui.requests.contact') }}: {{ $order->contact_id }}</p>
        </div>
        <span class="badge {{ $badge }} self-start text-xs">{{ __('ui.requests.status.'.$order->status) }}</span>
    </div>

    {{-- Result from the studio --}}
    <section class="card mt-8 p-6 {{ $order->status === 'completed' ? 'border-emerald-500/40' : '' }}">
        <h2 class="text-2xl">{{ __('ui.requests.result') }}</h2>
        @if($order->status === 'completed' && ($order->result_note || $order->filesOfKind('result')->count()))
            @if($order->result_note)<p class="mt-3 whitespace-pre-line text-ink-muted">{{ $order->result_note }}</p>@endif
            @if($order->filesOfKind('result')->count())
                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($order->filesOfKind('result') as $f)
                        <div class="overflow-hidden rounded-xl2 border border-line bg-surface-2">
                            @if($f->is_image)<button type="button" @click="$dispatch('open-image', { url: @js($fileUrl($f)), title: @js($f->name) })" class="block aspect-[4/3] w-full"><img src="{{ $fileUrl($f) }}" alt="{{ $f->name }}" class="h-full w-full object-cover"></button>
                            @else<div class="flex aspect-[4/3] items-center justify-center text-ink-faint"><x-icon name="file" size="28" /></div>@endif
                            <a href="{{ $fileUrl($f, true) }}" download data-no-loader class="flex items-center gap-2 px-3 py-2 text-xs text-accent hover:underline"><x-icon name="download" size="13" /> <span class="truncate">{{ $f->name }}</span></a>
                        </div>
                    @endforeach
                </div>
            @endif
        @else
            <p class="mt-3 text-ink-muted">{{ __('ui.requests.result_pending') }}</p>
        @endif
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_320px]">
        <div class="space-y-6">
            @foreach([['photo', __('ui.requests.your_photos')], ['furniture', __('ui.requests.furniture')], ['requirement', __('ui.requests.requirement_images')]] as [$kind, $title])
                @if($order->filesOfKind($kind)->count())
                    <section class="card p-6">
                        <h2 class="mb-4 text-xl">{{ $title }}</h2>
                        <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                            @foreach($order->filesOfKind($kind) as $f)
                                <button type="button" @click="$dispatch('open-image', { url: @js($fileUrl($f)), title: @js($f->name) })" class="aspect-square overflow-hidden rounded-lg bg-surface-2"><img src="{{ $fileUrl($f) }}" alt="{{ $f->name }}" loading="lazy" class="h-full w-full object-cover"></button>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
            @if($order->notes)<section class="card p-6"><h2 class="mb-3 text-xl">{{ __('ui.requests.notes') }}</h2><p class="whitespace-pre-line text-ink-muted">{{ $order->notes }}</p></section>@endif
        </div>
        <aside>
            <section class="card p-6">
                <h2 class="mb-4 text-xl">{{ __('ui.requests.your_choices') }}</h2>
                <dl class="space-y-3 text-sm">
                    @if($order->floorPlan)<div><dt class="text-xs uppercase tracking-wider text-ink-faint">{{ __('ui.requests.floor_plan') }}</dt><dd class="font-medium">{{ $order->floorPlan->name }}</dd></div>@endif
                    @if($order->area_sqm)<div><dt class="text-xs uppercase tracking-wider text-ink-faint">{{ __('ui.requests.area') }}</dt><dd class="font-medium">{{ $order->area_sqm }} m²</dd></div>@endif
                    @foreach($choices as $group => $value)<div><dt class="text-xs uppercase tracking-wider text-ink-faint">{{ $group }}</dt><dd class="font-medium">{{ $value }}</dd></div>@endforeach
                    @if(!$choices && !$order->floorPlan && !$order->area_sqm)<p class="text-ink-faint">—</p>@endif
                </dl>
            </section>
        </aside>
    </div>
</div>
@endsection
