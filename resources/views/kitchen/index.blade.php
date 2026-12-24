@extends('layouts.staff', ['title' => 'Kitchen Display'])

@section('header')
    <span x-data class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-semibold text-green-700 ring-1 ring-green-200">
        <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-green-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-green-500"></span></span>
        Live
    </span>
@endsection

@section('content')
<div x-data="kds()" x-init="start()" class="p-4 sm:p-6">
    <div x-show="!soundOn" class="mb-4 flex items-center justify-between rounded-xl bg-saffron-50 px-4 py-2.5 text-sm text-saffron-800 ring-1 ring-saffron-200">
        <span class="inline-flex items-center gap-2 font-medium">
            <svg class="size-4 text-saffron-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            Tap to enable the new-order sound
        </span>
        <button @click="soundOn = true; ding()" class="btn-sm btn-accent">Enable sound</button>
    </div>

    <div class="grid gap-5 lg:grid-cols-3">
        <template x-for="col in columns" :key="col.key">
            <section class="flex flex-col rounded-2xl bg-stone-100/80 ring-1 ring-stone-200/80 transition lg:min-h-[75vh]"
                     :class="dragOverCol === col.key && 'ring-2 ring-brand-500 bg-brand-50/40'"
                     @dragover.prevent="dragOverCol = col.key"
                     @dragleave="if (!$el.contains($event.relatedTarget)) dragOverCol = null"
                     @drop.prevent="onDrop(col.key)">
                <header class="flex items-center justify-between rounded-t-2xl border-b border-stone-200/80 bg-white px-4 py-3.5">
                    <h2 class="text-base font-bold" :class="col.color" x-text="col.title"></h2>
                    <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-bold text-stone-700" x-text="byStatus(col.key).length"></span>
                </header>
                <div class="flex-1 space-y-3 overflow-y-auto p-3">
                    <template x-for="o in byStatus(col.key)" :key="o.id">
                        <article draggable="true"
                                 @dragstart="dragId = o.id; $event.dataTransfer.effectAllowed = 'move'"
                                 @dragend="dragId = null; dragOverCol = null"
                                 class="cursor-grab active:cursor-grabbing rounded-xl bg-white p-4 shadow-xs ring-1 transition"
                                 :class="[
                                    dragId === o.id ? 'opacity-50 scale-[0.98]' : '',
                                    minutes(o) >= 20 && col.key !== 'ready' ? 'ring-red-400' : (isNew(o) ? 'ring-saffron-400 animate-pulse' : 'ring-stone-200/80')
                                 ]">
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="text-2xl font-extrabold text-stone-900">#<span x-text="o.number"></span></div>
                                    <div class="text-sm font-semibold text-brand-700" x-text="o.table"></div>
                                </div>
                                <div class="text-right">
                                    <div class="font-mono text-lg font-bold tabular-nums" :class="minutes(o) >= 20 ? 'text-red-600' : (minutes(o) >= 10 ? 'text-saffron-600' : 'text-brand-600')" x-text="elapsed(o.created_at, now)"></div>
                                    <div class="text-[11px] text-stone-400">since order</div>
                                </div>
                            </div>
                            <ul class="mt-3 space-y-1.5 border-t border-stone-100 pt-3">
                                <template x-for="(it, idx) in o.items" :key="idx">
                                    <li class="text-sm">
                                        <span class="font-bold text-stone-900" x-text="it.qty + ' ×'"></span>
                                        <span class="text-stone-700" x-text="it.name"></span>
                                        <div x-show="it.notes" class="ml-6 text-xs italic text-saffron-600" x-text="'→ ' + it.notes"></div>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="o.notes" class="mt-2.5 rounded-lg bg-saffron-50 px-2.5 py-1.5 text-xs font-medium text-saffron-700 ring-1 ring-saffron-200/60" x-text="'Note: ' + o.notes"></p>
                            <div class="mt-4 flex gap-2">
                                <template x-if="col.key === 'received'">
                                    <button @click="move(o, 'preparing')" class="btn btn-accent flex-1">Start preparing →</button>
                                </template>
                                <template x-if="col.key === 'preparing'">
                                    <div class="flex flex-1 gap-2">
                                        <button @click="move(o, 'received')" class="btn btn-light px-3" title="Move back">←</button>
                                        <button @click="move(o, 'ready')" class="btn btn-primary flex-1">Mark ready ✓</button>
                                    </div>
                                </template>
                                <template x-if="col.key === 'ready'">
                                    <div class="flex flex-1 gap-2">
                                        <button @click="move(o, 'preparing')" class="btn btn-light px-3" title="Move back">←</button>
                                        <button @click="move(o, 'served')" class="btn btn-light flex-1">Served</button>
                                    </div>
                                </template>
                            </div>
                        </article>
                    </template>
                    <p x-show="!byStatus(col.key).length" class="py-12 text-center text-sm text-stone-400">No orders</p>
                </div>
            </section>
        </template>
    </div>
</div>
@endsection

@push('scripts')
<script>
function kds() {
    return {
        orders: [], seen: new Set(), fresh: {}, now: Date.now(), soundOn: false, first: true, offset: 0,
        dragId: null, dragOverCol: null,
        columns: [
            { key: 'received', title: 'New', color: 'text-sky-600' },
            { key: 'preparing', title: 'Preparing', color: 'text-saffron-600' },
            { key: 'ready', title: 'Ready', color: 'text-brand-600' },
        ],
        onDrop(targetStatus) {
            this.dragOverCol = null;
            if (!this.dragId) return;
            const o = this.orders.find(x => x.id === this.dragId);
            this.dragId = null;
            if (o && o.status !== targetStatus) {
                this.move(o, targetStatus);
            }
        },
        byStatus(s) { return this.orders.filter(o => o.status === s); },
        minutes(o) { return (this.now - new Date(o.created_at).getTime()) / 60000; },
        isNew(o) { return this.fresh[o.id] && this.now - this.fresh[o.id] < 15000; },
        async load() {
            try {
                const r = await api(@js(route('kitchen.feed')));
                this.offset = Date.now() - new Date(r.server_time).getTime();
                let hasNew = false;
                r.orders.forEach(o => {
                    if (!this.seen.has(o.id)) {
                        this.seen.add(o.id);
                        if (!this.first) { hasNew = true; this.fresh[o.id] = Date.now(); }
                    }
                });
                this.orders = r.orders;
                if (hasNew && this.soundOn) ding();
                this.first = false;
            } catch (e) {}
        },
        async move(o, status) {
            const prev = o.status;
            o.status = status;
            if (status === 'served') this.orders = this.orders.filter(x => x.id !== o.id);
            try { await api(@js(url('kitchen/orders')) + '/' + o.id + '/status', 'POST', { status }); }
            catch (e) { o.status = prev; Alpine.store('toast').show(e.message, 'error'); this.load(); }
        },
        start() {
            this.load();
            setInterval(() => this.load(), 4000);
            setInterval(() => this.now = Date.now() - this.offset, 1000);
        },
    };
}
</script>
@endpush
