@extends('layouts.customer_portal', ['title' => 'Book Table Slot'])

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp
<div x-data="slotBooking()" class="space-y-4">
    <div>
        <h1 class="font-display text-2xl font-bold text-stone-900">Book a Table Slot</h1>
       
    </div>

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-3.5 text-sm font-medium text-red-700 ring-1 ring-red-200">
            @foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('customer.portal.slots.store') }}" class="space-y-4">
        @csrf

        {{-- 1. Choose Date & Table --}}
        <div class="card p-4">
            <h2 class="mb-3 text-xs font-bold uppercase tracking-wider text-stone-500">1. Choose Date &amp; Table</h2>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label">Booking Date</label>
                    <input type="date" name="booking_date" x-model="date" min="{{ today()->toDateString() }}" @change="loadSlots()" required class="input text-xs sm:text-sm"
                           :class="hours?.is_closed && 'ring-2 ring-red-400 text-red-700'">
                </div>
                <div class="relative" @click.outside="tableOpen = false">
                    <label class="label">Select Table(s)</label>
                    <template x-for="tid in tableIds" :key="tid">
                        <input type="hidden" name="dining_table_ids[]" :value="tid">
                    </template>
                    <button type="button" @click="tableOpen = !tableOpen"
                            class="flex w-full items-center justify-between gap-2 rounded-xl bg-white px-3 py-2.5 text-left text-xs font-semibold text-stone-800 ring-1 ring-stone-200 transition hover:ring-brand-500 focus:ring-2 focus:ring-brand-500 sm:text-sm"
                            :class="tableOpen && 'ring-2 ring-brand-500'">
                        <span class="truncate" x-text="tableLabel"></span>
                        <svg class="size-4 shrink-0 text-stone-400 transition-transform" :class="tableOpen && 'rotate-180 text-brand-600'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="tableOpen" x-cloak
                         class="absolute left-0 z-40 mt-1.5 max-h-60 w-full overflow-y-auto rounded-xl bg-white p-1 shadow-lg ring-1 ring-stone-200">
                        <div class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-stone-400">Tap to select 1 or more</div>
                        <template x-for="t in tablesList" :key="t.id">
                            <button type="button" @click="toggleTable(t.id)"
                                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-semibold transition"
                                    :class="tableIds.includes(String(t.id)) ? 'bg-brand-50 text-brand-700' : 'text-stone-700 hover:bg-stone-50'">
                                <span class="truncate" x-text="t.label"></span>
                                <svg x-show="tableIds.includes(String(t.id))" class="size-3.5 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Closed Date Alert --}}
            <div x-show="hours?.is_closed" x-cloak class="mt-3 flex items-center gap-2 rounded-xl bg-red-50 px-3.5 py-2.5 text-xs font-semibold text-red-700 ring-1 ring-red-200">
                <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span x-text="'Closed on ' + date + (hours?.label ? ' (' + hours.label + ')' : '') + ' — please choose another date.'"></span>
            </div>

            {{-- Upcoming Closed Dates Notice --}}
            @if ($closedDates->isNotEmpty())
                <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px] text-stone-500">
                    <span class="font-semibold text-red-600">Closed dates:</span>
                    @foreach ($closedDates as $cd)
                        <span class="rounded-md bg-red-50 px-2 py-0.5 font-medium text-red-700 ring-1 ring-red-200/70">
                            {{ $cd['formatted'] }} ({{ $cd['label'] }})
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- 2. Available Time Slots Dropdown --}}
        <div class="card p-4">
            <div class="mb-2 flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500">2. Available Time Slots (1 Hour)</h2>
                <span x-show="loading" x-cloak class="text-xs font-medium text-brand-600">Checking…</span>
            </div>

            <div x-show="hours && hours.label" x-cloak class="mb-2.5 inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-[11px] font-semibold text-brand-700 ring-1 ring-brand-200">
                <span x-text="hours?.label"></span>
            </div>

            {{-- Custom Green-Themed Dropdown for Slots --}}
            <div class="relative" @click.outside="slotOpen = false" x-show="available.length > 0">
                <input type="hidden" name="start_time" :value="selectedStart" required>
                <button type="button" @click="slotOpen = !slotOpen"
                        class="flex w-full items-center justify-between rounded-xl bg-white px-3.5 py-3 text-left text-sm font-semibold text-stone-900 ring-1 ring-stone-200 transition hover:ring-brand-500 focus:ring-2 focus:ring-brand-500"
                        :class="slotOpen && 'ring-2 ring-brand-500'">
                    <span x-text="selectedLabel || 'Select a time slot…'"></span>
                    <svg class="size-4 text-stone-400 transition-transform" :class="slotOpen && 'rotate-180 text-brand-600'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="slotOpen" x-cloak
                     class="absolute left-0 z-30 mt-1.5 max-h-60 w-full overflow-y-auto rounded-xl bg-white p-1 shadow-lg ring-1 ring-stone-200">
                    <template x-for="s in available" :key="s.start">
                        <button type="button" @click="selectedStart = s.start; slotOpen = false"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2.5 text-left text-xs font-semibold transition"
                                :class="selectedStart === s.start ? 'bg-brand-50 text-brand-700' : 'text-stone-700 hover:bg-stone-50'">
                            <span x-text="s.label"></span>
                            <svg x-show="selectedStart === s.start" class="size-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </button>
                    </template>
                </div>
            </div>

            <p x-show="!loading && available.length === 0" x-cloak class="py-4 text-center text-sm text-stone-500">
                <span x-text="hours?.is_closed ? 'Restaurant is closed for slot bookings on this date.' : 'No available slots left for this table on this date.'"></span>
            </p>

            {{-- Already Booked Slots: only shown when at least 1 slot is booked --}}
            <div x-show="booked.length > 0" x-cloak class="mt-4 border-t border-stone-100 pt-3">
                <h3 class="mb-2 text-[11px] font-bold uppercase tracking-wider text-stone-400">
                    Already Booked Slots
                </h3>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="b in booked" :key="b.id">
                        <div class="inline-flex items-center gap-1.5 rounded-lg bg-stone-100 px-2.5 py-1 text-[11px] font-medium text-stone-600 ring-1 ring-stone-200">
                            <span class="size-1.5 rounded-full bg-red-400"></span>
                            <span x-text="b.label"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- 3. Pre-Order Menu (1-column with Images & Full Dish Names) --}}
        <div class="card p-4">
            <div class="mb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500">3. Pre-Order Menu (Optional)</h2>
                    <p class="text-[11px] text-stone-400">Select dishes now so we prepare them for your arrival.</p>
                </div>
                <span class="badge bg-brand-50 text-brand-700" x-text="preCount + ' item(s)'"></span>
            </div>

            <div class="space-y-4">
                @foreach ($categories as $cat)
                    <div>
                        <div class="mb-2 text-xs font-bold uppercase tracking-wider text-brand-700">{{ $cat->name }}</div>
                        <div class="space-y-2">
                            @foreach ($cat->menuItems as $item)
                                <div class="flex items-center gap-3 rounded-xl bg-stone-50 p-2.5 ring-1 ring-stone-200/70">
                                    <div class="grid size-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-white ring-1 ring-stone-200/70">
                                        @if ($item->image_url)
                                            <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="size-full object-cover" loading="lazy">
                                        @else
                                            <svg class="size-5 text-stone-300" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2M7 2v20M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/></svg>
                                        @endif
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-sm font-semibold text-stone-900 leading-snug">{{ $item->name }}</div>
                                        <div class="mt-0.5 text-xs font-bold text-brand-700">{{ $m($item->price) }}</div>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <button type="button" @click="dec({{ $item->id }})" class="grid size-7 place-items-center rounded-lg bg-white font-bold text-stone-700 ring-1 ring-stone-200 hover:bg-stone-100">−</button>
                                        <span class="min-w-5 text-center text-xs font-bold" x-text="qty({{ $item->id }})"></span>
                                        <button type="button" @click="inc({{ $item->id }}, {{ (float) $item->price }}, @js($item->name))" class="grid size-7 place-items-center rounded-lg bg-brand-600 font-bold text-white hover:bg-brand-700">+</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Booking Summary --}}
        <div class="card p-4">
            <h3 class="font-bold text-stone-900">Booking Summary</h3>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-stone-500">Customer</dt><dd class="font-semibold">{{ $customer->display_name }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Mobile</dt><dd class="font-mono text-xs font-semibold">{{ $customer->phone }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Date</dt><dd class="font-semibold" x-text="date"></dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Slot</dt><dd class="font-semibold text-brand-700" x-text="selectedLabel || 'Not selected'"></dd></div>
            </dl>

            <template x-if="Object.keys(cart).length > 0">
                <div class="mt-4 border-t border-stone-100 pt-3">
                    <div class="mb-2 text-xs font-bold uppercase tracking-wider text-stone-400">Pre-Ordered Items</div>
                    <div class="space-y-1.5 text-xs">
                        <template x-for="([id, it], idx) in Object.entries(cart)" :key="id">
                            <div class="flex justify-between">
                                <span><b x-text="it.qty + '×'"></b> <span x-text="it.name"></span></span>
                                <span class="font-semibold" x-text="money(it.qty * it.price)"></span>
                                <input type="hidden" :name="'items[' + idx + '][id]'" :value="id">
                                <input type="hidden" :name="'items[' + idx + '][qty]'" :value="it.qty">
                            </div>
                        </template>
                    </div>
                    <div class="mt-2.5 flex justify-between border-t border-stone-100 pt-2 text-sm font-bold text-stone-900">
                        <span>Pre-Order Total</span>
                        <span x-text="money(preTotal)"></span>
                    </div>
                </div>
            </template>

            <div class="mt-4">
                <label class="label">Special Request (optional)</label>
                <textarea name="notes" rows="2" maxlength="500" placeholder="e.g. Window seat, less spicy…" class="input"></textarea>
            </div>

            <button type="submit" :disabled="!selectedStart" class="btn-primary mt-4 w-full py-3.5">
                Confirm Slot Booking
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function slotBooking() {
    return {
        date: @js($date),
        tableIds: @js($selectedTable ? [(string) $selectedTable->id] : []),
        tablesList: @js($tables->map(fn($t) => ['id' => (string) $t->id, 'name' => $t->name, 'label' => $t->name . ' (' . $t->seats . ' seats)'])->values()),
        tableOpen: false,
        available: @js($slotData['available']),
        booked: @js($slotData['booked']),
        hours: @js($slotData['hours'] ?? null),
        selectedStart: @js($slotData['available'][0]['start'] ?? ''),
        slotOpen: false,
        loading: false,
        cart: {},
        get tableLabel() {
            if (!this.tableIds.length) return 'Select table(s)…';
            if (this.tableIds.length === 1) {
                const f = this.tablesList.find(t => t.id === this.tableIds[0]);
                return f ? f.label : 'Select table(s)…';
            }
            return this.tableIds.map(id => this.tablesList.find(t => t.id === id)?.name).filter(Boolean).join(', ');
        },
        toggleTable(id) {
            id = String(id);
            if (this.tableIds.includes(id)) {
                if (this.tableIds.length > 1) {
                    this.tableIds = this.tableIds.filter(x => x !== id);
                }
            } else {
                this.tableIds.push(id);
            }
            this.loadSlots();
        },
        get selectedLabel() {
            const f = this.available.find(s => s.start === this.selectedStart);
            return f ? f.label : '';
        },
        get preCount() {
            return Object.values(this.cart).reduce((s, i) => s + i.qty, 0);
        },
        get preTotal() {
            return Object.values(this.cart).reduce((s, i) => s + i.qty * i.price, 0);
        },
        qty(id) { return this.cart[id]?.qty || 0; },
        inc(id, price, name) {
            if (!this.cart[id]) this.cart[id] = { qty: 0, price, name };
            this.cart[id].qty++;
        },
        dec(id) {
            if (!this.cart[id]) return;
            this.cart[id].qty--;
            if (this.cart[id].qty <= 0) delete this.cart[id];
        },
        async loadSlots() {
            if (!this.tableIds.length || !this.date) return;
            this.loading = true;
            this.slotOpen = false;
            try {
                const r = await api(@js(route('customer.portal.slots.availability')) + '?table_ids=' + this.tableIds.join(',') + '&date=' + this.date);
                this.available = r.available;
                this.booked = r.booked;
                this.hours = r.hours || null;
                this.selectedStart = r.available[0]?.start || '';
            } catch (e) {
                Alpine.store('toast').show(e.message, 'error');
            } finally {
                this.loading = false;
            }
        },
    };
}
</script>
@endpush
