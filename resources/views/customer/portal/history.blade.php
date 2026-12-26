@extends('layouts.customer_portal', ['title' => 'My History'])

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp
<div class="space-y-6" x-data="{ cancelOpen: false, cancelUrl: '', cancelInfo: '', reason: '' }">
    <div class="flex items-center justify-between">
        <h1 class="font-display text-2xl font-bold text-stone-900">Your History</h1>
        <a href="{{ route('customer.portal.slots') }}" class="btn-primary btn-sm">+ Book Slot</a>
    </div>

    {{-- Slot Bookings --}}
    <div class="card overflow-hidden">
        <div class="border-b border-stone-100 px-5 py-4">
            <h2 class="font-bold text-stone-900">Table Slot Bookings</h2>
        </div>
        <div class="divide-y divide-stone-100">
            @forelse ($slots as $s)
                <div class="flex flex-wrap items-start justify-between gap-3 p-5">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-stone-900">{{ $s->diningTable?->name }}</span>
                            <span class="text-xs font-medium text-stone-500">{{ $s->booking_date->format('d M Y') }} · {{ $s->time_range }}</span>
                        </div>
                        @if ($s->items->isNotEmpty())
                            <div class="mt-1.5 text-xs text-stone-600">
                                <b>Pre-order:</b> {{ $s->items->map(fn($i) => $i->quantity.'× '.$i->name)->implode(', ') }}
                                · <span class="font-bold text-brand-700">{{ $m($s->pre_order_total) }}</span>
                            </div>
                        @endif
                        @if ($s->notes)
                            <div class="mt-1 text-xs italic text-stone-400">“{{ $s->notes }}”</div>
                        @endif
                        @if ($s->status === 'cancelled' && $s->cancel_reason)
                            <div class="mt-1.5 text-xs font-medium text-red-600">Reason: {{ $s->cancel_reason }}</div>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="badge {{ ['booked' => 'bg-brand-50 text-brand-700', 'checked_in' => 'bg-sky-50 text-sky-700', 'completed' => 'bg-stone-100 text-stone-700', 'cancelled' => 'bg-red-50 text-red-600'][$s->status] ?? '' }}">
                            {{ \App\Models\TableSlot::STATUSES[$s->status] ?? $s->status }}
                        </span>
                        @if ($s->status === 'booked')
                            <button type="button"
                                    @click="cancelUrl = @js(route('customer.portal.slots.cancel', $s)); cancelInfo = @js(($s->diningTable?->name ?? 'Table') . ' · ' . $s->booking_date->format('d M Y') . ' (' . $s->time_range . ')'); reason = ''; cancelOpen = true"
                                    class="btn-light btn-sm text-red-600 hover:bg-red-50">Cancel</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="p-8 text-center text-sm text-stone-400">No table slots booked yet.</p>
            @endforelse
        </div>
    </div>

    {{-- Dine-in Orders --}}
    <div class="card overflow-hidden">
        <div class="border-b border-stone-100 px-5 py-4">
            <h2 class="font-bold text-stone-900">Table Orders</h2>
        </div>
        <div class="divide-y divide-stone-100">
            @forelse ($orders as $o)
                <div class="flex flex-wrap items-center justify-between gap-3 p-5">
                    <div>
                        <div class="font-bold text-stone-900">#{{ $o->order_number }} · {{ $o->diningTable?->name }}</div>
                        <div class="mt-0.5 text-xs text-stone-500">{{ $o->created_at->format('d M Y, h:i A') }}</div>
                        <div class="mt-1 text-xs text-stone-600">{{ $o->items->map(fn($i) => $i->quantity.'× '.$i->name)->implode(', ') }}</div>
                    </div>
                    <div class="text-right">
                        <div class="font-bold text-stone-900">{{ $m($o->total) }}</div>
                        <div class="mt-1 flex gap-1 justify-end"><x-status :status="$o->status" /><x-status :status="$o->payment_status" /></div>
                    </div>
                </div>
            @empty
                <p class="p-8 text-center text-sm text-stone-400">No dine-in orders yet.</p>
            @endforelse
        </div>
    </div>

    {{-- Cancel Reason Modal --}}
    <div x-show="cancelOpen" x-cloak
         @keydown.escape.window="cancelOpen = false"
         @click.self="cancelOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
        <form method="POST" :action="cancelUrl" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-2xl ring-1 ring-stone-200">
            @csrf
            <div class="mx-auto mb-3 grid size-12 place-items-center rounded-full bg-red-50 text-red-600 ring-4 ring-red-50/70">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h3 class="text-center text-lg font-bold text-stone-900">Cancel Slot Booking</h3>
            <p class="mt-1 text-center text-xs font-medium text-stone-500" x-text="cancelInfo"></p>

            <div class="mt-4 flex flex-wrap justify-center gap-1.5">
                @foreach (['Plan changed', 'Running late', 'Booked wrong time', 'Found another table'] as $quick)
                    <button type="button" @click="reason = @js($quick)"
                            class="rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 transition"
                            :class="reason === @js($quick) ? 'bg-red-600 text-white ring-red-600' : 'bg-stone-50 text-stone-600 ring-stone-200 hover:bg-stone-100'">
                        {{ $quick }}
                    </button>
                @endforeach
            </div>

            <div class="mt-3">
                <label class="label">Cancellation Reason <span class="text-red-500">*</span></label>
                <textarea name="cancel_reason" x-model.trim="reason" rows="2" maxlength="255" required placeholder="Please tell us why you are cancelling…" class="input"></textarea>
            </div>

            <div class="mt-4 flex gap-2">
                <button type="button" @click="cancelOpen = false" class="btn-light flex-1 py-2.5">Keep Slot</button>
                <button type="submit" :disabled="!reason" class="btn flex-1 bg-red-600 py-2.5 text-white hover:bg-red-700 disabled:opacity-50">Confirm Cancel</button>
            </div>
        </form>
    </div>
</div>
@endsection
