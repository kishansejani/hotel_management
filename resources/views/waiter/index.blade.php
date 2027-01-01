@extends('layouts.staff', ['title' => 'Waiter'])

@section('content')
<div x-data="waiter()" x-init="start()" class="mx-auto max-w-5xl p-4 sm:p-6">
    <div x-show="!soundOn" class="mb-4 flex items-center justify-between rounded-xl bg-saffron-50 px-4 py-2.5 text-sm text-saffron-800 ring-1 ring-saffron-200">
        <span class="inline-flex items-center gap-2 font-medium">
            <svg class="size-4 text-saffron-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            Enable sound alerts for waiter calls
        </span>
        <button @click="soundOn = true; ding()" class="btn-sm btn-accent">Enable</button>
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        {{-- Calls & bill requests --}}
        <section class="card p-5">
            <h2 class="mb-3 flex items-center justify-between text-base font-bold text-stone-900">
                <span class="inline-flex items-center gap-2">
                    <span class="grid size-7 place-items-center rounded-lg bg-saffron-50 text-saffron-600">
                        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.73 21a2 2 0 01-3.46 0"/></svg>
                    </span>
                    Table requests
                </span>
                <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-bold text-stone-700" x-text="requests.length"></span>
            </h2>
            <div class="space-y-2.5">
                <template x-for="r in requests" :key="r.id">
                    <div class="flex items-center gap-3 rounded-xl p-3 ring-1"
                         :class="r.type === 'bill' ? 'bg-brand-50 ring-brand-200' : 'bg-saffron-50 ring-saffron-200'">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white shadow-xs"
                              :class="r.type === 'bill' ? 'text-brand-600' : 'text-saffron-600'">
                            <svg x-show="r.type === 'bill'" class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <svg x-show="r.type !== 'bill'" class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="font-bold text-stone-900" x-text="r.table + (r.type === 'bill' ? ' · Bill' : ' · Calling')"></div>
                            <div class="text-xs text-stone-500">
                                <span x-show="r.payment_method" x-text="r.payment_method + ' · ' + money(r.bill_total) + ' · '"></span>
                                <span x-text="elapsed(r.created_at, now) + ' ago'"></span>
                            </div>
                        </div>
                        <template x-if="r.type === 'bill'">
                            <button @click="paid(r.table_code)" class="btn-sm btn btn-primary">Paid ✓</button>
                        </template>
                        <template x-if="r.type !== 'bill'">
                            <button @click="done(r)" class="btn-sm btn btn-light">Done</button>
                        </template>
                    </div>
                </template>
                <p x-show="!requests.length" class="py-6 text-center text-sm text-stone-400">No requests right now</p>
            </div>
        </section>

        {{-- Ready to serve --}}
        <section class="card p-5">
            <h2 class="mb-3 flex items-center justify-between text-base font-bold text-stone-900">
                <span class="inline-flex items-center gap-2">
                    <span class="grid size-7 place-items-center rounded-lg bg-brand-50 text-brand-600">
                        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    Ready to serve
                </span>
                <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-bold text-stone-700" x-text="ready.length"></span>
            </h2>
            <div class="space-y-2.5">
                <template x-for="o in ready" :key="o.id">
                    <div class="rounded-xl bg-brand-50/70 p-3.5 ring-1 ring-brand-200">
                        <div class="flex items-center justify-between">
                            <div class="font-bold text-stone-900"><span x-text="'#' + o.number"></span> · <span class="text-brand-700" x-text="o.table"></span></div>
                            <button @click="serve(o)" class="btn-sm btn btn-primary">Served ✓</button>
                        </div>
                        <div class="mt-1 text-sm text-stone-600" x-text="o.items.map(i => i.qty + '× ' + i.name).join(', ')"></div>
                    </div>
                </template>
                <p x-show="!ready.length" class="py-6 text-center text-sm text-stone-400">Nothing waiting</p>
            </div>
        </section>
    </div>

    {{-- Tables overview (click any table to view its details) --}}
    <section class="card mt-5 p-5">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-bold text-stone-900">Tables</h2>
            <span class="text-xs text-stone-400">Click any table to view details</span>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-5">
            <template x-for="t in tables" :key="t.code">
                <div @click="openTable(t)"
                     class="cursor-pointer rounded-xl p-3.5 ring-1 transition hover:shadow-sm"
                     :class="t.occupied ? (t.payment_status === 'requested' ? 'bg-brand-50 ring-brand-300 hover:ring-brand-400' : 'bg-saffron-50 ring-saffron-200 hover:ring-saffron-300') : 'bg-stone-50 ring-stone-200/80 hover:bg-white hover:ring-brand-200'">
                    <div class="flex items-center justify-between">
                        <div class="font-bold text-stone-900" x-text="t.name"></div>
                        <span class="size-2 rounded-full" :class="t.occupied ? (t.payment_status === 'requested' ? 'bg-brand-600' : 'bg-saffron-500') : 'bg-stone-300'"></span>
                    </div>
                    <div class="mt-1 text-xs font-medium" :class="t.occupied ? 'text-stone-700' : 'text-stone-400'"
                         x-text="t.occupied ? money(t.total) + (t.payment_status === 'requested' ? ' · bill asked' : ' · open') : 'Free · ' + t.seats + ' seats'"></div>
                    <button x-show="t.occupied" @click.stop="paid(t.code)" class="mt-2.5 w-full rounded-lg bg-white py-1.5 text-xs font-semibold text-brand-700 ring-1 ring-brand-200 transition hover:bg-brand-600 hover:text-white">Mark paid</button>
                </div>
            </template>
        </div>
    </section>

    {{-- Table Details Modal --}}
    <div x-show="activeTable" x-cloak
         @keydown.escape.window="selectedCode = null"
         @click.self="selectedCode = null"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
        <template x-if="activeTable">
            <div class="card flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-lg font-bold text-stone-900" x-text="activeTable.name"></h3>
                            <span class="badge"
                                  :class="activeTable.occupied ? 'bg-saffron-50 text-saffron-700' : 'bg-stone-100 text-stone-500'"
                                  x-text="activeTable.occupied ? (activeTable.payment_status === 'requested' ? 'Bill requested' : 'Occupied') : 'Free'"></span>
                        </div>
                        <p class="text-xs text-stone-500" x-text="activeTable.seats + ' seats · /t/' + activeTable.code"></p>
                    </div>
                    <button type="button" @click="selectedCode = null" class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-5">
                    <template x-if="!activeTable.occupied">
                        <div class="py-8 text-center">
                            <p class="text-sm font-medium text-stone-500">This table is currently free.</p>
                            <p class="mt-1 text-xs text-stone-400">No open orders or unpaid bills.</p>
                        </div>
                    </template>

                    <template x-if="activeTable.occupied">
                        <div class="space-y-4">
                            <template x-for="o in activeTable.orders" :key="o.id">
                                <div class="rounded-xl bg-stone-50 p-3.5 ring-1 ring-stone-200/70">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-stone-900" x-text="'Order #' + o.number"></span>
                                        <span class="badge bg-white text-stone-700 ring-1 ring-stone-200" x-text="o.status_label"></span>
                                    </div>
                                    <ul class="mt-2 space-y-1 text-sm text-stone-700">
                                        <template x-for="(it, idx) in o.items" :key="idx">
                                            <li class="flex items-start justify-between">
                                                <span><b x-text="it.qty + '×'"></b> <span x-text="it.name"></span></span>
                                            </li>
                                        </template>
                                    </ul>
                                    <div class="mt-2 border-t border-stone-200/60 pt-2 text-right text-xs font-bold text-stone-800" x-text="'Order total: ' + money(o.total)"></div>
                                </div>
                            </template>

                            <div class="rounded-xl bg-brand-50 p-4 ring-1 ring-brand-200">
                                <div class="space-y-1 text-sm">
                                    <div class="flex justify-between text-stone-600"><span>Subtotal</span><span x-text="money(activeTable.subtotal)"></span></div>
                                    <div class="flex justify-between text-stone-600"><span>Tax</span><span x-text="money(activeTable.tax)"></span></div>
                                    <div class="flex justify-between border-t border-brand-200 pt-2 text-base font-bold text-brand-900">
                                        <span>Total Bill</span>
                                        <span x-text="money(activeTable.total)"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-stone-100 bg-stone-50/70 px-5 py-3">
                    <div x-show="activeTable.occupied" class="flex items-center gap-1.5">
                        <select x-model="transferTarget" class="input py-1.5 text-xs w-36">
                            <option value="">Move to table...</option>
                            <template x-for="ot in tables.filter(x => x.code !== activeTable.code)" :key="ot.code">
                                <option :value="ot.code" x-text="ot.name + (ot.occupied ? ' (Merge)' : '')"></option>
                            </template>
                        </select>
                        <button type="button" @click="transferTable()" :disabled="!transferTarget" class="btn-light btn-sm text-brand-700 disabled:opacity-40">Move</button>
                    </div>
                    <div class="flex items-center gap-2 ml-auto">
                        <button type="button" @click="selectedCode = null" class="btn-light btn-sm">Close</button>
                        <button type="button" x-show="activeTable.occupied" @click="paid(activeTable.code); selectedCode = null" class="btn-primary btn-sm">Mark Table Paid</button>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
@endsection

@push('scripts')
<script>
function waiter() {
    return {
        requests: [], ready: [], tables: [], seen: new Set(), first: true, soundOn: false, now: Date.now(), selectedCode: null, transferTarget: '',
        get activeTable() {
            if (!this.selectedCode) return null;
            return this.tables.find(t => t.code === this.selectedCode) || null;
        },
        openTable(t) {
            this.selectedCode = t.code;
            this.transferTarget = '';
        },
        async transferTable() {
            if (!this.activeTable || !this.transferTarget) return;
            try {
                const res = await api(@js(url('waiter/tables')) + '/' + this.activeTable.code + '/transfer', 'POST', { target_code: this.transferTarget });
                Alpine.store('toast').show('Moved to ' + res.target);
                this.selectedCode = null;
                this.transferTarget = '';
                this.load();
            } catch (e) { Alpine.store('toast').show(e.message, 'error'); }
        },
        async load() {
            try {
                const r = await api(@js(route('waiter.feed')));
                const keys = [...r.requests.map(x => 'r' + x.id), ...r.ready.map(x => 'o' + x.id)];
                const hasNew = keys.some(k => !this.seen.has(k));
                keys.forEach(k => this.seen.add(k));
                Object.assign(this, { requests: r.requests, ready: r.ready, tables: r.tables });
                if (hasNew && !this.first && this.soundOn) ding();
                this.first = false;
            } catch (e) {}
        },
        async done(r) {
            this.requests = this.requests.filter(x => x.id !== r.id);
            await api(@js(url('waiter/requests')) + '/' + r.id + '/done', 'POST').catch(() => this.load());
        },
        async serve(o) {
            this.ready = this.ready.filter(x => x.id !== o.id);
            await api(@js(url('waiter/orders')) + '/' + o.id + '/served', 'POST').catch(() => this.load());
        },
        async paid(code) {
            const ok = await swalConfirm({
                title: 'Mark table as paid?',
                text: 'This will settle the whole unpaid bill for this table.',
                confirmText: 'Yes, mark paid',
            });
            if (!ok) return;
            try {
                await api(@js(url('waiter/tables')) + '/' + code + '/paid', 'POST');
                Alpine.store('toast').show('Payment recorded');
            } catch (e) { Alpine.store('toast').show(e.message, 'error'); }
            this.load();
        },
        start() {
            this.load();
            setInterval(() => this.load(), 5000);
            setInterval(() => this.now = Date.now(), 1000);
        },
    };
}
</script>
@endpush
