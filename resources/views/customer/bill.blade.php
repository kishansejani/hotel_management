@extends('layouts.customer', ['title' => 'Your Bill', 'back' => true])

@section('content')
@php $online = \App\Services\RazorpayService::enabled(); @endphp
<div class="px-4" x-data="billPage({{ $online ? 'true' : 'false' }})">
    <div class="mb-4 flex items-center justify-between gap-2">
        <h1 class="font-display text-2xl font-bold text-brand-800" x-text="$store.lang.t('Checkout & Bill')">Checkout & Bill</h1>
        @if ($bill['lines']->isNotEmpty())
            <a href="{{ route('customer.menu', $table) }}" class="rounded-full bg-brand-50 px-3 py-1.5 text-xs font-bold text-brand-700 ring-1 ring-brand-200" x-text="$store.lang.t('Order more')">+ Order more</a>
        @endif
    </div>

    @if ($bill['lines']->isEmpty())
        @if ($lastPayment)
            <div class="card p-6 text-center">
                <div class="text-5xl">✅</div>
                <h2 class="mt-3 font-display text-xl font-bold text-brand-800">Bill Paid!</h2>
                <p class="mt-1 text-sm text-stone-500">
                    Paid {{ \App\Models\Setting::money($lastPayment->amount) }} · {{ $lastPayment->paid_at?->format('h:i A') }}
                </p>
                <a :href="pdfUrl(@js(route('customer.bill.pdf', [$table, 'payment' => $lastPayment->id])))" class="btn-primary mt-5 flex w-full items-center justify-center gap-2 py-3.5 text-base">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Download Bill (PDF)
                </a>
                <a href="{{ route('customer.menu', $table) }}" class="btn-light mt-3 w-full">Order again</a>
            </div>
        @else
            <div class="card p-8 text-center">
                <div class="text-5xl">🧾</div>
                <p class="mt-3 text-stone-500">Nothing on your bill yet.</p>
                <a href="{{ route('customer.menu', $table) }}" class="btn-primary mt-4">Order something</a>
            </div>
        @endif
    @else
        <div class="card p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
                <span class="font-semibold text-stone-700">{{ $table->name }}</span>
                <span class="text-right">Orders: {{ $bill['orders']->pluck('order_number')->map(fn($n) => '#'.$n)->implode(', ') }}</span>
            </div>
            <ul class="divide-y divide-dashed divide-stone-200 text-sm">
                @foreach ($bill['lines'] as $line)
                    <li class="flex justify-between py-2.5">
                        <span><span class="font-medium">{{ $line['name'] }}</span> <span class="text-stone-400">× {{ $line['qty'] }}</span></span>
                        <span>{{ \App\Models\Setting::money($line['total']) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-2 space-y-1.5 border-t border-stone-200 pt-3 text-sm">
                <div class="flex justify-between"><span class="text-stone-500" x-text="$store.lang.t('Subtotal')">Subtotal</span><span>{{ \App\Models\Setting::money($bill['subtotal']) }}</span></div>
                <div class="flex justify-between"><span class="text-stone-500"><span x-text="$store.lang.t('Tax')">Tax</span> {{ rtrim(rtrim(number_format($bill['tax_percent'], 2), '0'), '.') }}%</span><span>{{ \App\Models\Setting::money($bill['tax']) }}</span></div>
                @if (($bill['discount'] ?? 0) > 0)
                    <div class="flex items-center justify-between text-brand-700 font-semibold">
                        <span class="inline-flex items-center gap-1.5">
                            <span x-text="$store.lang.t('Discount')">Discount</span> ({{ $bill['coupon_code'] }})
                            <form method="POST" action="{{ route('customer.coupon.remove', $table) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-[11px] font-medium text-red-500 underline" x-text="$store.lang.t('Remove')">Remove</button>
                            </form>
                        </span>
                        <span>− {{ \App\Models\Setting::money($bill['discount']) }}</span>
                    </div>
                @endif
                <div class="flex justify-between pt-2 text-lg font-bold"><span x-text="$store.lang.t('Total')">Total</span><span>{{ \App\Models\Setting::money($bill['total']) }}</span></div>
            </div>

            @if (($bill['discount'] ?? 0) <= 0)
                <form method="POST" action="{{ route('customer.coupon.apply', $table) }}" class="mt-4 flex gap-2 border-t border-stone-100 pt-3">
                    @csrf
                    <input name="code" required autocomplete="off" :placeholder="$store.lang.t('Promo / Coupon code')" placeholder="Promo / Coupon code" class="input flex-1 py-2 text-xs uppercase">
                    <button type="submit" class="btn-primary btn-sm shrink-0" x-text="$store.lang.t('Apply')">Apply</button>
                </form>

                @if ($coupons->isNotEmpty())
                    <div class="mt-3 space-y-2">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Available Offers</div>
                        @foreach ($coupons as $cp)
                            @php $eligible = $bill['subtotal'] >= (float) $cp->min_order; @endphp
                            <div class="flex items-center justify-between gap-2 rounded-xl px-3 py-2 text-xs ring-1 {{ $eligible ? 'bg-brand-50/70 ring-brand-200' : 'bg-stone-50 ring-stone-200/70 opacity-75' }}">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono font-bold text-brand-800">{{ $cp->code }}</span>
                                        <span class="font-semibold text-stone-700">
                                            · {{ $cp->type === 'percent' ? rtrim(rtrim((string) $cp->value, '0'), '.') . '% OFF' : \App\Models\Setting::money($cp->value) . ' OFF' }}
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-stone-500">
                                        @if ($cp->min_order > 0) Min order {{ \App\Models\Setting::money($cp->min_order) }} @else No minimum order @endif
                                        @if ($cp->max_discount) · Up to {{ \App\Models\Setting::money($cp->max_discount) }} @endif
                                    </div>
                                </div>
                                @if ($eligible)
                                    <form method="POST" action="{{ route('customer.coupon.apply', $table) }}" class="shrink-0">
                                        @csrf
                                        <input type="hidden" name="code" value="{{ $cp->code }}">
                                        <button type="submit" class="rounded-lg bg-brand-600 px-3 py-1.5 text-[11px] font-bold text-white transition hover:bg-brand-700">Apply</button>
                                    </form>
                                @else
                                    <span class="shrink-0 text-[11px] font-semibold text-stone-400">Add {{ \App\Models\Setting::money((float) $cp->min_order - $bill['subtotal']) }}</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif

            <a :href="pdfUrl(@js(route('customer.bill.pdf', $table)))" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-brand-50 py-2.5 text-xs font-bold text-brand-700 ring-1 ring-brand-200 transition hover:bg-brand-100">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span x-text="$store.lang.t('Download Bill PDF')">Download Bill PDF</span>
            </a>
        </div>

        @if ($bill['payment_status'] === 'requested')
            <div class="mt-4 rounded-2xl bg-brand-50 p-4 text-sm text-brand-800 ring-1 ring-brand-100">
                ✅ Bill requested ({{ \App\Models\Order::PAYMENT_METHODS[$bill['orders']->first()->payment_method] ?? '' }}). Our staff will help you shortly.
            </div>
        @endif

        <form method="POST" action="{{ route('customer.bill.request', $table) }}" class="mt-5" @submit="if (method === 'online') { $event.preventDefault(); payOnline(); }">
            @csrf
            <h2 class="mb-3 font-bold" x-text="$store.lang.t('How would you like to pay?')">How would you like to pay?</h2>
            <div class="space-y-2">
                @foreach ([
                    'online' => ['💳', 'Online Payment', $online ? 'UPI / Card / Wallet / Netbanking' : 'Card / UPI / Wallet · coming soon', ! $online],
                    'cash' => ['💵', 'Cash at Table', 'Waiter will collect at your table', false],
                    'counter' => ['🏪', 'Pay at Counter', 'Pay on your way out', false],
                ] as $key => [$icon, $label, $hint, $disabled])
                    <label class="card flex cursor-pointer items-center gap-3 p-4 {{ $disabled ? 'opacity-50' : '' }}"
                           :class="method === '{{ $key }}' && 'ring-2 ring-brand-500'">
                        <input type="radio" name="payment_method" value="{{ $key }}" x-model="method" class="sr-only" @disabled($disabled)>
                        <span class="text-2xl">{{ $icon }}</span>
                        <span class="flex-1"><span class="block font-semibold">{{ $label }}</span><span class="text-xs text-stone-500">{{ $hint }}</span></span>
                        <span class="grid size-5 place-items-center rounded-full ring-2" :class="method === '{{ $key }}' ? 'ring-brand-500' : 'ring-stone-300'">
                            <span class="size-2.5 rounded-full" :class="method === '{{ $key }}' && 'bg-brand-500'"></span>
                        </span>
                    </label>
                @endforeach
            </div>
            <button class="btn-primary mt-5 w-full py-4 text-base" :disabled="paying">
                <span x-text="method === 'online' ? (paying ? 'Opening payment…' : 'Pay Online · {{ \App\Models\Setting::money($bill['total']) }}') : 'Request Bill'"></span>
            </button>
        </form>

        <a href="{{ route('customer.review', $table) }}" class="mt-4 block text-center text-sm font-semibold text-brand-600">⭐ Rate your meal</a>
    @endif
</div>
@endsection

@push('scripts')
<script>
function billPage(online) {
    return {
        method: online ? 'online' : 'cash',
        paying: false,
        pdfUrl(base) {
            try {
                const g = JSON.parse(localStorage.getItem('guest:' + @js($table->code)));
                if (g && g.name) {
                    const sep = base.includes('?') ? '&' : '?';
                    return base + sep + 'name=' + encodeURIComponent(g.name) + (g.phone ? '&phone=' + encodeURIComponent(g.phone) : '');
                }
            } catch {}
            return base;
        },
        async payOnline() {
            this.paying = true;
            try {
                await payWithRazorpay(@js(route('customer.pay.create', $table)), {
                    onPaid: (r) => setTimeout(() => window.location = r.redirect, 1200),
                    onClose: () => { this.paying = false; },
                });
            } catch (e) {
                Alpine.store('toast').show(e.message, 'error');
                this.paying = false;
            }
        },
    };
}
</script>
@endpush
