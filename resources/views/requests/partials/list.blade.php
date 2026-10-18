{{-- The customer's custom orders (My Studio tab). Expects $requests. --}}
@php $badge = ['new' => 'badge-accent', 'in_review' => 'badge-warn', 'completed' => 'badge-free', 'cancelled' => 'badge-neutral']; @endphp
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-ink-muted">{{ __('ui.requests.total', ['count' => $requests->count()]) }}</p>
    <a href="{{ route('requests.create') }}" class="btn-primary"><x-icon name="plus" size="15" /> {{ __('ui.requests.new') }}</a>
</div>
@if($requests->count())
    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>{{ __('ui.requests.order') }}</th><th>{{ __('ui.requests.contact') }}</th><th>{{ __('ui.requests.files') }}</th><th>{{ __('ui.requests.submitted') }}</th><th>{{ __('ui.requests.status_label') }}</th><th></th></tr></thead>
            <tbody>
                @foreach($requests as $r)
                    <tr>
                        <td class="font-medium">{{ __('ui.requests.number', ['number' => $r->number]) }}</td>
                        <td class="text-ink-muted">{{ $r->contact_id }}</td>
                        <td class="text-ink-muted">{{ $r->files_count }}</td>
                        <td class="text-ink-muted">{{ $r->created_at->format('M j, Y') }}</td>
                        <td><span class="badge {{ $badge[$r->status] }}">{{ __('ui.requests.status.'.$r->status) }}</span></td>
                        <td class="text-right"><a href="{{ route('requests.show', $r) }}" class="text-sm text-accent hover:underline">{{ $r->status === 'completed' ? __('ui.requests.see_result') : __('ui.requests.view') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <x-empty-state icon="clipboard" :title="__('ui.requests.empty')" :text="__('ui.requests.intro')">
        <a href="{{ route('requests.create') }}" class="btn-primary">{{ __('ui.requests.new') }}</a>
    </x-empty-state>
@endif
