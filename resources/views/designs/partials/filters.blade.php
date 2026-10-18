<div class="space-y-7">
    <div>
        <p class="label">{{ __('ui.filters.style') }}</p>
        <div class="space-y-1">
            @foreach($categories as $c)
                @php $on = in_array($c->slug, $filters['category']); @endphp
                <a href="{{ $toggle('category', $c->slug) }}" class="flex items-center justify-between rounded-xl2 px-2 py-1.5 text-sm hover:bg-surface-2">
                    <span class="flex items-center gap-2.5"><span class="flex h-4 w-4 items-center justify-center rounded border {{ $on ? 'border-accent bg-accent text-accent-fg' : 'border-line' }}">@if($on)<x-icon name="check" size="11" />@endif</span><span class="{{ $on ? 'font-medium' : 'text-ink-muted' }}">{{ $c->name }}</span></span>
                    <span class="text-xs text-ink-faint">{{ $c->designs_count }}</span>
                </a>
            @endforeach
        </div>
    </div>
    <div>
        <p class="label">{{ __('ui.filters.room') }}</p>
        <div class="space-y-1">
            @foreach($rooms as $r)
                @php $on = in_array($r->slug, $filters['roomType']); @endphp
                <a href="{{ $toggle('roomType', $r->slug) }}" class="flex items-center justify-between rounded-xl2 px-2 py-1.5 text-sm hover:bg-surface-2">
                    <span class="flex items-center gap-2.5"><span class="flex h-4 w-4 items-center justify-center rounded border {{ $on ? 'border-accent bg-accent text-accent-fg' : 'border-line' }}">@if($on)<x-icon name="check" size="11" />@endif</span><span class="{{ $on ? 'font-medium' : 'text-ink-muted' }}">{{ $r->name }}</span></span>
                    <span class="text-xs text-ink-faint">{{ $r->designs_count }}</span>
                </a>
            @endforeach
        </div>
    </div>
    @if($floorPlans->count())
        <div>
            <p class="label">{{ __('ui.filters.floor_plan') }}</p>
            <div class="space-y-1">
                @foreach($floorPlans as $fp)
                    @php $on = in_array($fp->slug, $filters['floorPlan']); @endphp
                    <a href="{{ $toggle('floorPlan', $fp->slug) }}" class="flex items-center justify-between rounded-xl2 px-2 py-1.5 text-sm hover:bg-surface-2">
                        <span class="flex items-center gap-2.5"><span class="flex h-4 w-4 items-center justify-center rounded border {{ $on ? 'border-accent bg-accent text-accent-fg' : 'border-line' }}">@if($on)<x-icon name="check" size="11" />@endif</span><span class="{{ $on ? 'font-medium' : 'text-ink-muted' }}">{{ $fp->name }}</span></span>
                        <span class="text-xs text-ink-faint">{{ $fp->designs_count }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
    @if(count($sizes))
        <div>
            <p class="label">{{ __('ui.filters.size') }}</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $url(['size' => '']) }}" class="chip {{ !$filters['size'] ? 'chip-active' : '' }}">{{ __('ui.filters.all') }}</a>
                @foreach($sizes as $size => $n)<a href="{{ $url(['size' => $size]) }}" class="chip {{ $filters['size'] === (int) $size ? 'chip-active' : '' }}">{{ $size }} m² <span class="opacity-60">{{ $n }}</span></a>@endforeach
            </div>
        </div>
    @endif
    <div>
        <p class="label">{{ __('ui.nav.panorama') }}</p>
        <a href="{{ $url(['panorama' => $filters['panorama'] ? '' : 1]) }}" class="chip {{ $filters['panorama'] ? 'chip-active' : '' }}"><x-icon name="view360" size="13" /> {{ __('ui.filters.panorama') }}</a>
    </div>
    <div>
        <p class="label">{{ __('ui.filters.price') }}</p>
        <div class="flex flex-wrap gap-2">
            @foreach([['', __('ui.filters.all')], ['free', __('ui.filters.free')], ['paid', __('ui.filters.paid')]] as [$v, $l])
                <a href="{{ $url(['price' => $v]) }}" class="chip {{ $filters['price'] === $v ? 'chip-active' : '' }}">{{ $l }}</a>
            @endforeach
        </div>
    </div>
    @if(count($tags))
        <div>
            <p class="label">{{ __('ui.filters.tags') }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach($tags as $tag => $n)<a href="{{ $toggle('tag', $tag) }}" class="chip {{ in_array($tag, $filters['tag']) ? 'chip-active' : '' }}">#{{ $tag }}</a>@endforeach
            </div>
        </div>
    @endif
    @if($activeCount)
        <a href="{{ route('designs.index', array_filter(['q' => $filters['q']])) }}" class="btn-ghost w-full"><x-icon name="x" size="14" /> {{ __('ui.filters.clear') }}</a>
    @endif
</div>
