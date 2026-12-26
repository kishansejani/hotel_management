@extends('layouts.admin', ['title' => 'Slot Bookings'])

@section('actions')
    <div x-data>
        <button type="button" @click="$dispatch('open-slot-hours')" class="btn-primary btn-sm inline-flex items-center gap-1.5">
            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Slot Hours &amp; Festival Dates
        </button>
    </div>
@endsection

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp

{{-- KPI Cards --}}
<div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-brand-600"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Today's Slots</div>
                <div class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $todayCount }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-saffron-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Upcoming Slots</div>
                <div class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $upcomingCount }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-saffron-50 text-saffron-600 ring-1 ring-saffron-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Today Pre-Orders</div>
                <div class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $m($todayPreOrder) }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Completed</div>
                <div class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $completedCount }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>
</div>

<div x-data="smartTable('slots', [
    { key: 'date', label: 'Date & Slot' },
    { key: 'table', label: 'Table' },
    { key: 'customer', label: 'Customer' },
    { key: 'items', label: 'Pre-Ordered Menu' },
    { key: 'total', label: 'Amount' },
    { key: 'status', label: 'Status' },
])">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Search customer or mobile…" class="input w-56">
            <x-select name="table"
                      :options="$tables->pluck('name', 'id')->all()"
                      :value="request('table')"
                      placeholder="All tables"
                      :auto-submit="true"
                      class="w-36" />
            <x-select name="status"
                      :options="\App\Models\TableSlot::STATUSES"
                      :value="request('status')"
                      placeholder="All statuses"
                      :auto-submit="true"
                      class="w-40" />
            <input type="date" name="date" value="{{ request('date') }}" class="input w-40 py-2" onchange="this.form.submit()">
            <button class="btn-light">Filter</button>
            @if (request()->hasAny(['q', 'table', 'status', 'date']))
                <a href="{{ route('admin.slots.index') }}" class="btn-light btn-sm">Clear</a>
            @endif
        </form>

        <x-table-columns />
    </div>

    <div class="card overflow-x-auto">
        <table class="table-basic">
            <thead>
                <tr>
                    <x-th-sort col="date" :index="0" label="Date & Slot" />
                    <x-th-sort col="table" :index="1" label="Table" />
                    <x-th-sort col="customer" :index="2" label="Customer" />
                    <x-th-sort col="items" :index="3" label="Pre-Ordered Menu" />
                    <x-th-sort col="total" :index="4" label="Amount" />
                    <x-th-sort col="status" :index="5" label="Status" />
                </tr>
            </thead>
            <tbody x-ref="tbody">
            @forelse ($slots as $s)
                <tr data-row>
                    <td x-show="isVisible('date')" data-sort="{{ $s->booking_date->format('Y-m-d') . ' ' . $s->start_time }}" class="whitespace-nowrap">
                        <div class="font-semibold text-stone-900">{{ $s->booking_date->format('d M Y') }}</div>
                        <div class="text-xs font-medium text-brand-700">{{ $s->time_range }}</div>
                    </td>
                    <td x-show="isVisible('table')" class="font-medium text-stone-800">{{ $s->diningTable?->name }}</td>
                    <td x-show="isVisible('customer')" data-sort="{{ $s->customer_name }}">
                        <div class="font-semibold text-stone-900">{{ $s->customer_name }}</div>
                        <div class="font-mono text-xs text-stone-500">{{ $s->customer_phone }}</div>
                    </td>
                    <td x-show="isVisible('items')" class="max-w-xs text-xs text-stone-600">
                        @if ($s->items->isNotEmpty())
                            {{ $s->items->map(fn($i) => $i->quantity.'× '.$i->name)->implode(', ') }}
                        @else
                            <span class="text-stone-400">No pre-order</span>
                        @endif
                    </td>
                    <td x-show="isVisible('total')" data-sort="{{ $s->pre_order_total }}" class="font-semibold text-stone-900">
                        {{ $s->pre_order_total > 0 ? $m($s->pre_order_total) : '–' }}
                    </td>
                    <td x-show="isVisible('status')" data-sort="{{ $s->status }}">
                        <form method="POST" action="{{ route('admin.slots.status', $s) }}">
                            @csrf
                            <x-select name="status"
                                      :options="\App\Models\TableSlot::STATUSES"
                                      :value="$s->status"
                                      placeholder=""
                                      size="sm"
                                      :auto-submit="true"
                                      class="w-36" />
                        </form>
                        @if ($s->status === 'cancelled' && $s->cancel_reason)
                            <div class="mt-1 max-w-[160px] text-[11px] text-red-600">{{ $s->cancel_reason }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-stone-500">No slot bookings yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $slots->links() }}</div>

{{-- Modal: Default Slot Hours & Festival/Special Date Overrides --}}
<div x-data="{ open: false, closed: false }"
     @open-slot-hours.window="open = true"
     @keydown.escape.window="open = false"
     x-show="open" x-cloak
     @click.self="open = false"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
    <div class="card flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
            <div>
                <h3 class="text-base font-bold text-stone-900">Manage Slot Hours &amp; Festival Dates</h3>
                <p class="text-xs text-stone-500">Set default daily hours or extend/close hours for specific festival dates.</p>
            </div>
            <button type="button" @click="open = false" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="flex-1 space-y-6 overflow-y-auto p-5">
            {{-- Default Daily Hours --}}
            <form method="POST" action="{{ route('admin.slots.settings') }}" class="rounded-xl bg-stone-50 p-4 ring-1 ring-stone-200/70 space-y-3">
                @csrf
                <h4 class="text-xs font-bold uppercase tracking-wider text-stone-600">Default Daily Slot Hours</h4>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label">Open Time</label>
                        <input type="time" name="slot_open_time" value="{{ $openTime }}" required class="input bg-white">
                    </div>
                    <div>
                        <label class="label">Close Time</label>
                        <input type="time" name="slot_close_time" value="{{ $closeTime }}" required class="input bg-white">
                    </div>
                </div>
                <button class="btn-primary btn-sm">Save Default Hours</button>
            </form>

            {{-- Add Special / Festival Date Override --}}
            <form method="POST" action="{{ route('admin.slots.overrides.store') }}" class="rounded-xl bg-brand-50/50 p-4 ring-1 ring-brand-200/70 space-y-3">
                @csrf
                <h4 class="text-xs font-bold uppercase tracking-wider text-brand-800">Special / Festival Date Hours</h4>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label">Date</label>
                        <input type="date" name="override_date" min="{{ today()->toDateString() }}" required class="input bg-white">
                    </div>
                    <div>
                        <label class="label">Occasion / Note (optional)</label>
                        <input type="text" name="label" maxlength="100" placeholder="e.g. Diwali Special" class="input bg-white">
                    </div>
                    <div>
                        <label class="label">Open Time</label>
                        <input type="time" name="open_time" value="{{ $openTime }}" :disabled="closed" class="input bg-white">
                    </div>
                    <div>
                        <label class="label">Close Time</label>
                        <input type="time" name="close_time" value="23:59" :disabled="closed" class="input bg-white">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-medium text-stone-700">
                    <input type="checkbox" name="is_closed" value="1" x-model="closed" class="size-4 rounded text-brand-600">
                    <span>Mark this date as Closed (no slots available)</span>
                </label>
                <button class="btn-primary btn-sm">Save Date Override</button>
            </form>

            {{-- Existing Upcoming Overrides --}}
            @if ($overrides->isNotEmpty())
                <div>
                    <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-stone-400">Active Date Overrides</h4>
                    <div class="space-y-2">
                        @foreach ($overrides as $ov)
                            <div class="flex items-center justify-between rounded-xl bg-white p-3 ring-1 ring-stone-200">
                                <div>
                                    <div class="text-sm font-bold text-stone-900">
                                        {{ $ov->override_date->format('d M Y') }}
                                        @if ($ov->label)<span class="ml-1 text-xs font-semibold text-brand-700">· {{ $ov->label }}</span>@endif
                                    </div>
                                    <div class="text-xs text-stone-500">
                                        {{ $ov->is_closed ? 'Closed' : (\Carbon\Carbon::parse($ov->open_time)->format('h:i A') . ' – ' . \Carbon\Carbon::parse($ov->close_time)->format('h:i A')) }}
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('admin.slots.overrides.destroy', $ov) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn-light btn-sm text-red-600 hover:bg-red-50">Remove</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
