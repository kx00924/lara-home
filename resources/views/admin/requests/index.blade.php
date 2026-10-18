@extends('layouts.admin')
@section('title', 'Custom orders')

@php $badge = ['new' => 'badge-accent', 'in_review' => 'badge-warn', 'completed' => 'badge-free', 'cancelled' => 'badge-neutral']; @endphp

@section('content')
<div x-data="bulkTable()">
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex min-w-[240px] flex-1 items-center gap-2 rounded-pill border border-line bg-surface px-4 py-2 sm:max-w-sm">
            @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <x-icon name="search" size="15" class="text-ink-faint" />
            <input name="q" value="{{ $q }}" placeholder="Search customer, contact, notes, #id…" class="w-full bg-transparent text-sm outline-none">
        </form>
        <div class="flex flex-wrap gap-1 rounded-pill bg-surface-2 p-1">
            @foreach(['', ...$statuses] as $s)
                <a href="{{ route('admin.requests.index', array_filter(['status' => $s, 'q' => $q])) }}" class="rounded-pill px-3 py-1.5 text-xs font-medium {{ $status === $s ? 'bg-surface shadow-soft' : 'text-ink-muted' }}">{{ $s ? __('ui.requests.status.'.$s) : 'All' }} <span class="opacity-60">{{ $s ? ($counts[$s] ?? 0) : array_sum($counts) }}</span></a>
            @endforeach
        </div>
        <x-admin.per-page :paginator="$orders" />
        <a href="{{ route('admin.request-options.index') }}" class="btn-ghost ml-auto"><x-icon name="sliders" size="14" /> Form options</a>
    </div>

    <div class="card overflow-x-auto">
        @if($orders->count())
            <table class="table-base">
                <thead><tr>
                    <th class="w-8"><input type="checkbox" :checked="allSelected" @change="toggleAll($event.target.checked)" class="accent-accent" aria-label="Select all"></th>
                    <th class="w-12">No.</th>
                    <x-admin.sort-th key="id" label="Order" :sort="$sort" :dir="$dir" />
                    <th>Customer</th><th>Contact</th><th>Home</th><th>Files</th>
                    <x-admin.sort-th key="status" label="Status" :sort="$sort" :dir="$dir" />
                    <x-admin.sort-th key="created_at" label="Date" :sort="$sort" :dir="$dir" />
                    <th></th>
                </tr></thead>
                <tbody>
                    @foreach($orders as $o)
                        <tr class="hover:bg-surface-2/50" :class="selected.includes('{{ $o->id }}') ? 'bg-accent-soft/40' : ''">
                            <td><input type="checkbox" value="{{ $o->id }}" data-row-id="{{ $o->id }}" x-model="selected" class="accent-accent" aria-label="Select order {{ $o->id }}"></td>
                            <td class="text-xs text-ink-faint">{{ $orders->firstItem() + $loop->index }}</td>
                            <td><a href="{{ route('admin.requests.show', $o) }}" class="font-mono text-xs font-semibold hover:text-accent">#{{ $o->id }}</a><p class="text-[11px] text-ink-faint">customer's #{{ $o->number }}</p></td>
                            <td><p class="font-medium">{{ $o->user?->name ?? '—' }}</p><p class="text-xs text-ink-faint">{{ $o->user?->email }}</p></td>
                            <td class="text-sm">{{ $o->contact_id }}</td>
                            <td class="text-xs text-ink-muted">{{ $o->floorPlan?->name ?? '—' }}@if($o->area_sqm)<br>{{ $o->area_sqm }} m²@endif</td>
                            <td class="text-xs text-ink-muted">{{ $o->files_count }}</td>
                            <td><span class="badge {{ $badge[$o->status] }}">{{ __('ui.requests.status.'.$o->status) }}</span></td>
                            <td class="text-xs text-ink-muted">{{ $o->created_at->format('M j, Y') }}</td>
                            <td>
                                <div class="flex items-center justify-end gap-3 whitespace-nowrap">
                                    <a href="{{ route('admin.requests.show', $o) }}" class="btn-ghost !px-3 !py-1.5 !text-xs">Open</a>
                                    <x-delete-form :action="route('admin.requests.destroy', $o)" :item="'order #'.$o->id" message="All uploaded photos and result files are deleted too. This cannot be undone." />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="py-14 text-center text-sm text-ink-muted">No custom orders{{ $status ? ' with this status' : ' yet' }}.</p>
        @endif
    </div>
    @include('admin.partials.bulk-bar', ['action' => route('admin.requests.bulk'), 'actions' => ['in_review' => 'Mark in review', 'completed' => 'Mark completed', 'new' => 'Mark new', 'cancelled' => 'Mark cancelled', 'delete' => 'Delete']])
    {{ $orders->links() }}
</div>
@endsection
