@extends('layouts.customer', ['title' => 'Menu', 'back' => true])

@section('content')
<div x-data="menuPage()" x-init="init()">
    {{-- Running table tab banner --}}
    @if ($openOrdersCount > 0)
        <div class="px-4 pt-1 pb-2.5">
            <div class="flex items-center justify-between gap-2 rounded-2xl bg-brand-50 px-3.5 py-2.5 text-xs ring-1 ring-brand-200">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="relative flex size-2 shrink-0"><span class="absolute inline-flex size-full animate-ping rounded-full bg-brand-500 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-brand-600"></span></span>
                    <span class="truncate font-semibold text-brand-900">
                        Table Tab: {{ $openOrdersCount }} {{ Str::plural('order', $openOrdersCount) }} · {{ \App\Models\Setting::money($openBillTotal) }}
                    </span>
                </div>
                <div class="flex shrink-0 items-center gap-1.5">
                    <a href="{{ route('customer.orders', $table) }}" class="rounded-lg bg-white px-2.5 py-1 font-bold text-brand-700 ring-1 ring-brand-200" x-text="$store.lang.t('Track')">Track</a>
                    <a href="{{ route('customer.bill', $table) }}" class="rounded-lg bg-brand-600 px-2.5 py-1 font-bold text-white" x-text="$store.lang.t('Checkout')">Checkout</a>
                </div>
            </div>
        </div>
    @endif

    {{-- Category tabs --}}
    <div class="sticky top-[60px] z-20 bg-cream/95 backdrop-blur">
        <div class="no-scrollbar flex gap-2 overflow-x-auto px-4 pb-3 pt-1">
            <template x-for="cat in menu" :key="cat.id">
                <button @click="jump(cat.id)"
                        class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="active === cat.id ? 'bg-brand-600 text-white shadow-sm' : 'bg-white text-stone-600 ring-1 ring-stone-200'"
                        x-text="$store.lang.t(cat.name)"></button>
            </template>
        </div>
        <div class="px-4 pb-3">
            <input x-model="search" type="search" :placeholder="$store.lang.t('Search dishes…')" placeholder="Search dishes…" class="input rounded-full bg-white text-base sm:text-sm">
        </div>
    </div>

    <div class="space-y-7 px-4 pt-2">
        <template x-for="cat in filtered" :key="cat.id">
            <section :id="'cat-' + cat.id" class="scroll-mt-36">
                <h2 class="mb-3 font-display text-xl font-bold text-brand-800" x-text="$store.lang.t(cat.name)"></h2>
                <div class="space-y-3">
                    <template x-for="item in cat.items" :key="item.id">
                        <div class="card flex gap-3 p-3" :class="!item.available && 'opacity-60'">
                            <button type="button" @click="openDish(item)" class="relative size-24 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-saffron-100 to-brand-100">
                                <template x-if="item.image"><img :src="item.image" :alt="item.name" class="size-full object-cover" loading="lazy"></template>
                                <template x-if="!item.image"><span class="grid size-full place-items-center text-4xl" x-text="emoji(cat.name)"></span></template>
                            </button>
                            <div class="flex min-w-0 flex-1 flex-col">
                                <button type="button" @click="openDish(item)" class="text-left">
                                    <div class="flex items-center gap-1.5">
                                        <span class="grid size-3.5 shrink-0 place-items-center rounded-sm border border-green-600">
                                            <span class="size-1.5 rounded-full bg-green-600"></span>
                                        </span>
                                        <h3 class="truncate font-semibold" x-text="item.name"></h3>
                                    </div>
                                    <p class="mt-0.5 line-clamp-2 text-xs text-stone-500" x-text="item.description"></p>
                                </button>
                                <div class="mt-auto flex items-center justify-between pt-2">
                                    <div>
                                        <span class="font-bold text-stone-900" x-text="money(item.price)"></span>
                                        <div x-show="(item.variants && item.variants.length) || item.jain_available" class="text-[10px] font-semibold text-brand-600">
                                            <span x-show="item.variants && item.variants.length">Variants</span>
                                            <span x-show="item.variants && item.variants.length && item.jain_available"> · </span>
                                            <span x-show="item.jain_available">Jain</span>
                                        </div>
                                    </div>
                                    <template x-if="!item.available">
                                        <span class="badge bg-stone-100 text-stone-500" x-text="$store.lang.t('Not available')">Not available</span>
                                    </template>
                                    <template x-if="item.available">
                                        <div>
                                            <button type="button" x-show="!$store.cart.qty(item.id)" @click="onAddClick(item)" class="btn-sm rounded-lg bg-brand-50 px-5 py-1.5 text-sm font-bold text-brand-700 ring-1 ring-brand-200" x-text="$store.lang.t('Cart')">Cart</button>
                                            <div x-show="$store.cart.qty(item.id)" class="flex items-center rounded-lg bg-brand-600 text-white">
                                                <button @click="$store.cart.dec(item.id)" class="px-3 py-1.5 font-bold">−</button>
                                                <span class="min-w-6 text-center text-sm font-bold" x-text="$store.cart.qty(item.id)"></span>
                                                <button @click="$store.cart.add(item)" class="px-3 py-1.5 font-bold">+</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </template>
        <p x-show="!filtered.length" class="py-10 text-center text-stone-500" x-text="$store.lang.t('No dishes found.')">No dishes found.</p>
    </div>

    {{-- Cart bar --}}
    <div x-show="$store.cart.count" x-cloak x-transition class="fixed inset-x-0 bottom-[calc(68px+env(safe-area-inset-bottom))] z-30 mx-auto max-w-md px-4">
        <button @click="cartOpen = true" class="flex w-full items-center justify-between gap-2 rounded-2xl bg-brand-700 px-4 py-3.5 text-white shadow-xl active:scale-[.99]">
            <span class="truncate text-sm"><span class="font-bold" x-text="$store.cart.count"></span> item(s) · <span class="font-bold" x-text="money($store.cart.subtotal)"></span></span>
            <span class="shrink-0 font-bold" x-text="$store.lang.t('View Cart →')">View Cart →</span>
        </button>
    </div>

    {{-- Item detail sheet --}}
    <div x-show="sheetItem" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center bg-black/50" @click.self="sheetItem=null">
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white">
            <template x-if="sheetItem">
                <div>
                    <div class="relative h-56 bg-gradient-to-br from-saffron-100 to-brand-100">
                        <template x-if="sheetItem.image"><img :src="sheetItem.image" class="size-full object-cover"></template>
                        <template x-if="!sheetItem.image"><span class="grid size-full place-items-center text-7xl" x-text="emoji(itemCat)"></span></template>
                        <button type="button" @click="sheetItem=null" class="absolute right-3 top-3 grid size-9 place-items-center rounded-full bg-white/90 text-lg">✕</button>
                    </div>
                    <div class="p-5 pb-8">
                        <h2 class="font-display text-2xl font-bold" x-text="sheetItem.name"></h2>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="badge bg-green-50 text-green-700" x-text="$store.lang.t('Pure Veg')">Pure Veg</span>
                            <span x-show="sheetItem.prep_time" class="badge bg-stone-100 text-stone-700">⏱ <span x-text="sheetItem.prep_time"></span></span>
                            <span x-show="sheetItem.spice_level" class="badge bg-saffron-50 text-saffron-600">🌶 <span x-text="sheetItem.spice_level"></span></span>
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-stone-600" x-text="sheetItem.description"></p>

                        <template x-if="sheetItem.variants && sheetItem.variants.length">
                            <div class="mt-4">
                                <div class="text-xs font-bold uppercase tracking-wider text-stone-500" x-text="$store.lang.t('Select Portion')">Select Portion</div>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <button type="button" @click="selectedVariant = ''"
                                            class="rounded-xl px-3.5 py-2 text-xs font-bold ring-1 transition"
                                            :class="selectedVariant === '' ? 'bg-brand-600 text-white ring-brand-600' : 'bg-stone-50 text-stone-700 ring-stone-200 hover:bg-stone-100'">
                                        Regular · <span x-text="money(sheetItem.price)"></span>
                                    </button>
                                    <template x-for="v in sheetItem.variants" :key="v.name">
                                        <button type="button" @click="selectedVariant = v.name"
                                                class="rounded-xl px-3.5 py-2 text-xs font-bold ring-1 transition"
                                                :class="selectedVariant === v.name ? 'bg-brand-600 text-white ring-brand-600' : 'bg-stone-50 text-stone-700 ring-stone-200 hover:bg-stone-100'">
                                            <span x-text="v.name"></span> · <span x-text="money(v.price)"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="sheetItem.jain_available">
                            <label class="mt-4 flex cursor-pointer items-center justify-between rounded-xl bg-brand-50/60 px-3.5 py-2.5 ring-1 ring-brand-200">
                                <div>
                                    <div class="text-xs font-bold text-brand-900" x-text="$store.lang.t('Jain Preparation')">Jain Preparation</div>
                                    <div class="text-[11px] text-brand-700" x-text="$store.lang.t('No onion, no garlic')">No onion, no garlic</div>
                                </div>
                                <input type="checkbox" x-model="selectedJain" class="size-4 rounded border-stone-300 text-brand-600 focus:ring-brand-500">
                            </label>
                        </template>

                        <div class="mt-6 flex items-center gap-3">
                            <span class="text-2xl font-bold" x-text="money(activeItemPrice())"></span>
                            <template x-if="sheetItem.available">
                                <div class="ml-auto flex items-center gap-3">
                                    <div class="flex items-center rounded-xl ring-1 ring-stone-200">
                                        <button type="button" @click="qty = Math.max(1, qty - 1)" class="px-4 py-2.5 text-lg font-bold">−</button>
                                        <span class="w-6 text-center font-bold" x-text="qty"></span>
                                        <button type="button" @click="qty++" class="px-4 py-2.5 text-lg font-bold">+</button>
                                    </div>
                                    <button type="button" @click="addConfiguredToCart()" class="btn-primary py-3" x-text="$store.lang.t('Add to Cart')">Add to Cart</button>
                                </div>
                            </template>
                            <span x-show="!sheetItem.available" class="badge ml-auto bg-stone-100 py-1.5 text-stone-500">Not available right now</span>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Cart sheet --}}
    <div x-show="cartOpen" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center bg-black/50" @click.self="cartOpen=false">
        <div x-show="cartOpen" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white p-5 pb-8">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xl font-bold" x-text="$store.lang.t('Your Cart')">Your Cart</h2>
                <button @click="cartOpen=false" class="text-stone-400">✕</button>
            </div>
            <div class="divide-y divide-stone-100">
                <template x-for="line in $store.cart.lines" :key="line.id + '-' + (line.variant || '') + '-' + (line.jain ? 1 : 0)">
                    <div class="py-3">
                        <div class="flex items-center gap-3">
                            <div class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-stone-100 text-stone-300 ring-1 ring-stone-200/70">
                                <template x-if="line.image"><img :src="line.image" :alt="line.name" class="size-full object-cover"></template>
                                <template x-if="!line.image">
                                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2M7 2v20M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/></svg>
                                </template>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate font-semibold" x-text="line.name"></div>
                                <div class="text-xs text-stone-500" x-text="money(line.price) + ' each'"></div>
                            </div>
                            <div class="flex items-center rounded-lg bg-brand-600 text-white">
                                <button @click="$store.cart.dec(line.id)" class="px-2.5 py-1 font-bold">−</button>
                                <span class="min-w-5 text-center text-sm font-bold" x-text="line.qty"></span>
                                <button @click="$store.cart.add(line)" class="px-2.5 py-1 font-bold">+</button>
                            </div>
                            <div class="w-16 text-right text-sm font-semibold" x-text="money(line.qty * line.price)"></div>
                        </div>
                        <input x-model="line.notes" @change="$store.cart.save()" maxlength="200" placeholder="Note (e.g. less spicy)" class="mt-2 w-full rounded-lg bg-stone-50 px-3 py-1.5 text-xs outline-none focus:ring-1 focus:ring-brand-400">
                    </div>
                </template>
            </div>
            <textarea x-model="notes" rows="2" maxlength="500" :placeholder="$store.lang.t('Any instructions for the kitchen?')" placeholder="Any instructions for the kitchen?" class="input mt-3 text-base sm:text-sm"></textarea>
            <div class="mt-4 space-y-1 text-sm">
                <div class="flex justify-between"><span class="text-stone-500" x-text="$store.lang.t('Subtotal')">Subtotal</span><span x-text="money($store.cart.subtotal)"></span></div>
                <div class="flex justify-between"><span class="text-stone-500"><span x-text="$store.lang.t('Tax')">Tax</span> ({{ \App\Models\Setting::get('tax_percent') }}%)</span><span x-text="money($store.cart.subtotal * taxRate)"></span></div>
                <div class="flex justify-between pt-1 text-base font-bold"><span x-text="$store.lang.t('Order Total')">Order Total</span><span x-text="money($store.cart.subtotal * (1 + taxRate))"></span></div>
            </div>
            <p class="mt-2 text-center text-xs text-stone-500">Orders add to your {{ $table->name }} tab · Pay once at Checkout</p>
            <button @click="placeOrder" :disabled="placing || !$store.cart.count" class="btn-primary mt-3 w-full py-4 text-base">
                <span x-text="placing ? $store.lang.t('Sending to kitchen…') : ($store.lang.t('Place Order') + ' · ' + @js($table->name))"></span>
            </button>
        </div>
    </div>

    {{-- Mandatory Guest Name & Mobile Modal --}}
    <div x-show="guestModal" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs">
        <form @submit.prevent="saveGuest()" class="w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-stone-200">
            <div class="mx-auto mb-3 grid size-12 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </div>
            <h2 class="text-center font-display text-xl font-bold text-stone-900">Welcome to {{ \App\Models\Setting::get('restaurant_name') }}</h2>
            <p class="mt-1 text-center text-xs text-stone-500">{{ $table->name }} · Enter your details to view the menu</p>

            <div class="mt-5 space-y-3">
                <div>
                    <label class="label">Your Name <span class="text-red-500">*</span></label>
                    <input type="text" x-model.trim="guestName" required maxlength="80" placeholder="Enter your name" class="input">
                </div>
                <div>
                    <label class="label">Mobile Number <span class="text-red-500">*</span></label>
                    <input type="tel" x-model.trim="guestPhone" required inputmode="numeric" pattern="[0-9]{10}" maxlength="10" placeholder="10-digit mobile number" class="input" :readonly="phoneLocked" :class="phoneLocked && 'bg-stone-100 text-stone-500'">
                </div>
                <p x-show="guestErr" x-cloak class="text-xs font-medium text-red-600" x-text="guestErr"></p>
            </div>

            <button type="submit" class="btn-primary mt-5 w-full py-3.5 text-base">Continue to Menu</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function menuPage() {
    return {
        menu: @js($menu),
        active: null, search: '', sheetItem: null, itemCat: '', qty: 1, selectedVariant: null, selectedJain: false,
        cartOpen: false, notes: '', placing: false,
        guestModal: false, guestName: '', guestPhone: '', guestErr: '', phoneLocked: false,
        taxRate: {{ (float) \App\Models\Setting::get('tax_percent') }} / 100,
        async saveGuest() {
            if (!this.guestName) { this.guestErr = 'Please enter your name.'; return; }
            if (!/^[0-9]{10}$/.test(this.guestPhone)) { this.guestErr = 'Please enter a valid 10-digit mobile number.'; return; }
            this.guestErr = '';
            try {
                await api(@js(route('customer.guest', $table)), 'POST', { name: this.guestName, phone: this.guestPhone });
            } catch {}
            localStorage.setItem('guest:' + @js($table->code), JSON.stringify({ name: this.guestName, phone: this.guestPhone }));
            this.guestModal = false;
        },
        init() {
            const serverGuest = @js($sessionGuest ?? null);
            const hasOpenOrders = @js($openOrdersCount > 0);
            try {
                if (serverGuest && serverGuest.name && serverGuest.phone) {
                    this.guestName = serverGuest.name;
                    this.guestPhone = serverGuest.phone;
                    localStorage.setItem('guest:' + @js($table->code), JSON.stringify({ name: serverGuest.name, phone: serverGuest.phone }));
                } else if (serverGuest && serverGuest.phone && !serverGuest.name) {
                    this.guestPhone = serverGuest.phone;
                    this.phoneLocked = true;
                    this.guestModal = true;
                } else if (hasOpenOrders) {
                    const localGuest = JSON.parse(localStorage.getItem('guest:' + @js($table->code)));
                    if (localGuest && localGuest.name && localGuest.phone) {
                        this.guestName = localGuest.name;
                        this.guestPhone = localGuest.phone;
                    } else {
                        this.guestModal = true;
                    }
                } else {
                    localStorage.removeItem('guest:' + @js($table->code));
                    this.guestModal = true;
                }
            } catch {
                this.guestModal = true;
            }
            Alpine.store('cart').load(@js($table->code));
            // Drop cart lines whose item no longer exists / is unavailable, and sync images.
            const byId = new Map(this.menu.flatMap(c => c.items.filter(i => i.available).map(i => [i.id, i])));
            const cart = Alpine.store('cart');
            cart.lines = cart.lines.filter(l => byId.has(l.id)).map(l => ({ ...l, image: byId.get(l.id).image || l.image || null }));
            cart.save();
            this.active = this.menu[0]?.id;
            const obs = new IntersectionObserver((entries) => {
                entries.forEach(e => { if (e.isIntersecting) this.active = Number(e.target.id.replace('cat-', '')); });
            }, { rootMargin: '-40% 0px -55% 0px' });
            this.$nextTick(() => document.querySelectorAll('[id^=cat-]').forEach(el => obs.observe(el)));
        },
        get filtered() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.menu;
            return this.menu.map(c => ({ ...c, items: c.items.filter(i => (i.name + ' ' + (i.description || '')).toLowerCase().includes(q)) }))
                            .filter(c => c.items.length);
        },
        jump(id) { this.active = id; document.getElementById('cat-' + id)?.scrollIntoView({ behavior: 'smooth' }); },
        onAddClick(dish) {
            if ((dish.variants && dish.variants.length > 0) || dish.jain_available) {
                this.openDish(dish);
            } else {
                Alpine.store('cart').add(dish);
            }
        },
        openDish(dish) {
            this.sheetItem = dish;
            this.qty = 1;
            this.selectedVariant = '';
            this.selectedJain = false;
            this.itemCat = this.menu.find(c => c.items.includes(dish))?.name || '';
        },
        activeItemPrice() {
            if (!this.sheetItem) return 0;
            if (this.selectedVariant && this.sheetItem.variants) {
                const v = this.sheetItem.variants.find(x => x.name === this.selectedVariant);
                if (v) return Number(v.price);
            }
            return Number(this.sheetItem.price);
        },
        addConfiguredToCart() {
            if (!this.sheetItem) return;
            const label = this.sheetItem.name
                + (this.selectedVariant ? ' (' + this.selectedVariant + ')' : '')
                + (this.selectedJain ? ' [Jain]' : '');
            Alpine.store('cart').add({
                ...this.sheetItem,
                name: label,
                price: this.activeItemPrice(),
                variant: this.selectedVariant,
                jain: this.selectedJain,
            }, this.qty);
            this.sheetItem = null;
            Alpine.store('toast').show('Added to cart');
        },
        emoji(cat) {
            const c = (cat || '').toLowerCase();
            if (c.includes('drink') || c.includes('bever')) return '🥤';
            if (c.includes('dessert') || c.includes('sweet')) return '🍨';
            if (c.includes('start')) return '🥟';
            return '🍛';
        },
        async placeOrder() {
            this.placing = true;
            const cart = Alpine.store('cart');
            try {
                const r = await api(@js(route('customer.order.store', $table)), 'POST', {
                    items: cart.lines.map(l => ({ id: l.id, qty: l.qty, variant: l.variant || null, jain: !!l.jain, notes: l.notes || null })),
                    notes: this.notes || null,
                    customer_name: this.guestName || null,
                    customer_phone: this.guestPhone || null,
                });
                cart.clear();
                this.cartOpen = false;
                Alpine.store('toast').show('Order #' + r.order_number + ' sent to kitchen!');
                window.location = r.redirect;
            } catch (e) {
                Alpine.store('toast').show(e.message, 'error');
                this.placing = false;
            }
        },
    };
}
</script>
@endpush
