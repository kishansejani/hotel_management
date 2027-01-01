@extends('layouts.customer', ['title' => 'Welcome'])

@section('content')
<div x-data="{
        ...welcome(),
        guestName: @js($guestName ?? ''),
        init() {
            if (!this.guestName) {
                try {
                    const g = JSON.parse(localStorage.getItem('guest:' + @js($table->code)));
                    if (g && g.name) this.guestName = g.name;
                } catch {}
            }
        }
     }" class="px-4">
    <section class="relative overflow-hidden rounded-3xl bg-brand-700 px-6 pb-8 pt-7 text-white">
        <div class="absolute -right-10 -top-10 size-40 rounded-full bg-brand-500/30"></div>
        <div class="absolute -bottom-16 -left-8 size-44 rounded-full bg-brand-500/40"></div>
        <div class="relative">
            <p class="text-sm font-medium text-brand-100"
               x-text="guestName ? ('Welcome, ' + guestName + ' 👋') : @js('Welcome to ' . \App\Models\Setting::get('restaurant_name') . ' 👋')"></p>
            <h1 class="mt-1 font-display text-3xl font-bold leading-tight">{{ \App\Models\Setting::get('restaurant_tagline') }}</h1>
            <div class="mt-5 inline-flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2.5 ring-1 ring-white/20">
                <span class="text-xs uppercase tracking-wider text-brand-100">You are at</span>
                <span class="font-display text-2xl font-bold">{{ $table->name }}</span>
            </div>
        </div>
    </section>

    <a href="{{ route('customer.menu', $table) }}"
       class="mt-4 flex items-center justify-between rounded-2xl bg-brand-600 px-5 py-5 text-white shadow-lg shadow-brand-600/25 transition hover:bg-brand-700 active:scale-[.99]">
        <div>
            <div class="text-lg font-bold">View Menu</div>
            <div class="text-sm text-brand-100">Browse dishes &amp; order in a few taps</div>
        </div>
        <span class="grid size-11 place-items-center rounded-full bg-white/20">
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7"/></svg>
        </span>
    </a>

    @if ($activeOrders)
        <a href="{{ route('customer.orders', $table) }}" class="mt-3 flex items-center gap-3 rounded-2xl bg-brand-50 px-4 py-3 text-sm ring-1 ring-brand-100">
            <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-brand-500 opacity-75"></span><span class="relative inline-flex size-2.5 rounded-full bg-brand-500"></span></span>
            <span class="font-semibold text-brand-800">{{ $activeOrders }} order(s) in progress</span>
            <span class="ml-auto font-semibold text-brand-600">Track →</span>
        </a>
    @endif

    <div class="mt-4 grid grid-cols-2 gap-3">
        <button @click="callWaiter" :disabled="busy" class="card flex flex-col items-start gap-3 p-4 text-left active:scale-[.98]">
            <span class="grid size-11 place-items-center rounded-xl bg-saffron-50 text-2xl">🙋</span>
            <span><span class="block font-bold">Request Waiter</span><span class="text-xs text-stone-500">One tap, we'll come</span></span>
        </button>
        <button @click="wifi = true" class="card flex flex-col items-start gap-3 p-4 text-left active:scale-[.98]">
            <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-600">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5l8.5 8.5a2 2 0 010 2.8l-5.2 5.2a2 2 0 01-2.8 0L4 11V6a3 3 0 013-3z"/></svg>
            </span>
            <span><span class="block font-bold">Today's Offers</span><span class="text-xs text-stone-500">Coupons &amp; discounts</span></span>
        </button>
        <a href="{{ route('customer.bill', $table) }}" class="card flex flex-col items-start gap-3 p-4 active:scale-[.98]">
            <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-2xl">🧾</span>
            <span><span class="block font-bold">Request Bill</span><span class="text-xs text-stone-500">View & pay</span></span>
        </a>
        <a href="{{ route('customer.review', $table) }}" class="card flex flex-col items-start gap-3 p-4 active:scale-[.98]">
            <span class="grid size-11 place-items-center rounded-xl bg-amber-50 text-2xl">⭐</span>
            <span><span class="block font-bold">Reviews</span><span class="text-xs text-stone-500">Tell us how it was</span></span>
        </a>
    </div>

    {{-- Offers sheet --}}
    @php
        $offers = \App\Models\Coupon::where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()))
            ->orderBy('min_order')
            ->get();
    @endphp
    <div x-show="wifi" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center bg-black/40" @click.self="wifi=false">
        <div x-show="wifi" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" class="max-h-[80vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white p-6 pb-10">
            <div class="mx-auto mb-5 h-1.5 w-12 rounded-full bg-stone-200"></div>
            <h2 class="font-display text-xl font-bold text-brand-800">Today's Offers &amp; Coupons</h2>
            <p class="mt-1 text-xs text-stone-500">Apply any code at Checkout to get instant savings.</p>
            <div class="mt-4 space-y-2.5">
                @forelse ($offers as $of)
                    <div class="flex items-center justify-between gap-3 rounded-2xl bg-brand-50/70 p-3.5 ring-1 ring-brand-200">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-lg bg-white px-2 py-0.5 font-mono text-xs font-bold text-brand-800 ring-1 ring-brand-200">{{ $of->code }}</span>
                                <span class="text-xs font-bold text-brand-700">
                                    {{ $of->type === 'percent' ? rtrim(rtrim((string) $of->value, '0'), '.') . '% OFF' : \App\Models\Setting::money($of->value) . ' OFF' }}
                                </span>
                            </div>
                            <div class="mt-1 text-[11px] text-stone-600">
                                @if ($of->min_order > 0) Min order {{ \App\Models\Setting::money($of->min_order) }} @else No minimum order @endif
                                @if ($of->max_discount) · Up to {{ \App\Models\Setting::money($of->max_discount) }} @endif
                            </div>
                        </div>
                        <button type="button" @click="copy(@js($of->code))" class="btn-primary btn-sm shrink-0">Copy</button>
                    </div>
                @empty
                    <div class="rounded-2xl bg-stone-50 p-6 text-center text-sm text-stone-500">
                        No active promo codes right now.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function welcome() {
    return {
        wifi: false, copied: false, busy: false,
        async callWaiter() {
            this.busy = true;
            try {
                const r = await api(@js(route('customer.waiter', $table)), 'POST');
                Alpine.store('toast').show(r.message);
            } catch (e) { Alpine.store('toast').show(e.message, 'error'); }
            this.busy = false;
        },
        async copy(text) {
            try { await navigator.clipboard.writeText(text); }
            catch {
                const t = document.createElement('textarea'); t.value = text; document.body.appendChild(t);
                t.select(); document.execCommand('copy'); t.remove();
            }
            this.copied = true; setTimeout(() => this.copied = false, 2000);
        },
    };
}
</script>
@endpush
