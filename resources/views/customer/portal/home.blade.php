@extends('layouts.customer_portal', ['title' => 'Welcome'])

@section('content')
<div class="space-y-6" x-data="{ activeTable: @js($tables->first()?->code ?? '01'), bookedCodes: @js($upcomingSlots->pluck('diningTable.code')->filter()->values()) }">
    {{-- Welcome Banner --}}
    <div class="card relative overflow-hidden bg-gradient-to-br from-brand-700 to-brand-900 p-6 text-white sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-200">{{ \App\Models\Setting::get('restaurant_name') }}</p>
                <h1 class="mt-1 font-display text-2xl font-bold sm:text-3xl">Welcome, {{ $customer->display_name }}!</h1>
                <p class="mt-1 text-sm text-brand-100">{{ $customer->phone }} · Scan a table QR or book a table slot with pre-ordered food.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('customer.portal.slots') }}" class="btn btn-sm bg-white text-brand-800 hover:bg-brand-50" x-text="$store.lang.t('Book Table Slot →')">
                    Book Table Slot →
                </a>
                <a :href="'/t/' + activeTable + '/menu'" class="btn btn-sm bg-brand-600 text-white ring-1 ring-white/30 hover:bg-brand-500" x-text="$store.lang.t('Open Menu →')">
                    Open Menu →
                </a>
            </div>
        </div>
    </div>

    {{-- Direct QR Codes Grid --}}
    <div class="card p-5 sm:p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-stone-900" x-text="$store.lang.t('Table QR Codes')">Table QR Codes</h2>
                <p class="text-xs text-stone-500">Pick a table to view its QR code or open its menu directly.</p>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($tables as $t)
                    <button type="button" @click="activeTable = '{{ $t->code }}'"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                            :class="activeTable === '{{ $t->code }}' ? 'bg-brand-600 text-white shadow-xs' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'">
                        {{ $t->name }}
                    </button>
                @endforeach
            </div>
        </div>

        @foreach ($tables as $t)
            <div x-show="activeTable === '{{ $t->code }}'" x-cloak
                 class="flex flex-col items-center gap-4 rounded-2xl bg-stone-50 p-5 text-center ring-1 ring-stone-200/70">
                <div class="rounded-2xl bg-white p-3.5 shadow-xs ring-1 ring-stone-200">
                    <div class="w-40 [&>svg]:h-auto [&>svg]:w-full">{!! $qr->inline($t->url, 180) !!}</div>
                </div>
                <div class="w-full">
                    <span class="badge bg-brand-50 text-brand-700">{{ $t->seats }} Seats</span>
                    <h3 class="mt-1.5 font-display text-xl font-bold text-stone-900">{{ $t->name }}</h3>
                    <p class="mt-1 text-xs text-stone-500">Scan this QR code at the table or tap below to browse the menu.</p>
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <a href="{{ $t->url }}" class="btn-primary btn-sm py-2.5">Open Menu →</a>
                        <a href="{{ route('customer.portal.slots', ['table' => $t->id]) }}" class="btn-light btn-sm py-2.5">Book Slot</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Upcoming Booked Slots (filtered by selected table) --}}
    @if ($upcomingSlots->isNotEmpty())
        <div class="card p-5" x-show="bookedCodes.includes(activeTable)" x-cloak>
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-bold text-stone-900">Your Upcoming Slot Bookings</h2>
                <a href="{{ route('customer.portal.history') }}" class="text-xs font-semibold text-brand-600 hover:underline">View all →</a>
            </div>
            <div class="space-y-2.5">
                @foreach ($upcomingSlots as $s)
                    <div x-show="activeTable === '{{ $s->diningTable?->code }}'" x-cloak
                         class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-brand-50/60 p-3.5 ring-1 ring-brand-200/70">
                        <div>
                            <div class="font-bold text-stone-900">{{ $s->diningTable?->name }} · {{ $s->booking_date->format('d M Y') }}</div>
                            <div class="text-xs font-medium text-brand-700">{{ $s->time_range }} ({{ $s->items->count() }} pre-ordered items)</div>
                        </div>
                        <span class="badge bg-brand-600 text-white">{{ \App\Models\TableSlot::STATUSES[$s->status] ?? $s->status }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
