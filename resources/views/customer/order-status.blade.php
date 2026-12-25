@extends('layouts.customer', ['title' => 'Order #'.$order->order_number, 'back' => true])

@section('content')
<div x-data="tracker()" x-init="start()" class="px-4 pb-6">
    {{-- Status Header Card --}}
    <div class="card overflow-hidden">
        <div class="border-b border-stone-100 bg-gradient-to-br from-brand-50 via-white to-saffron-50/40 px-6 py-6 text-center">
            <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-600 text-white shadow-sm ring-4 ring-brand-100">
                <svg class="size-7" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <h1 class="mt-3.5 font-display text-2xl font-bold text-stone-900">Order Confirmed</h1>
            <p class="mt-1 text-sm font-medium text-stone-500">Order #{{ $order->order_number }} · {{ $table->name }}</p>

            <div class="mt-3.5 flex items-center justify-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold ring-1"
                      :class="paid ? 'bg-brand-50 text-brand-700 ring-brand-200' : 'bg-saffron-50 text-saffron-700 ring-saffron-200'">
                    <span class="size-1.5 rounded-full" :class="paid ? 'bg-brand-600' : 'bg-saffron-500'"></span>
                    <span x-text="paid ? 'Paid' : 'Added to {{ $table->name }} tab'"></span>
                </span>
            </div>
        </div>

        {{-- Live status tracker --}}
        <div class="px-6 py-6">
            <template x-if="status === 'cancelled'">
                <div class="rounded-xl bg-red-50 p-4 text-center text-sm font-semibold text-red-700 ring-1 ring-red-200">
                    This order was cancelled. Please ask a waiter.
                </div>
            </template>

            <ol x-show="status !== 'cancelled'" class="relative space-y-5">
                <template x-for="(step, i) in steps" :key="step.key">
                    <li class="relative flex items-start gap-4">
                        <div x-show="i < steps.length - 1"
                             class="absolute left-[19px] top-10 h-6 w-0.5 transition-colors"
                             :class="i < index ? 'bg-brand-500' : 'bg-stone-200'"></div>

                        <div class="relative grid size-10 shrink-0 place-items-center rounded-xl transition-all"
                             :class="i < index
                                ? 'bg-brand-600 text-white shadow-xs'
                                : (i === index ? 'bg-saffron-500 text-white shadow-sm ring-4 ring-saffron-100' : 'bg-stone-100 text-stone-400')">
                            {{-- Completed check --}}
                            <svg x-show="i < index" class="size-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            {{-- Step SVG icons --}}
                            <svg x-show="i >= index && step.key === 'received'" class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <svg x-show="i >= index && step.key === 'preparing'" class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 12c2-2.96 0-7-1-8 0 3.038-1.773 4.741-3 6-1.226 1.26-2 3.24-2 5a6 6 0 1012 0c0-1.532-1.056-3.94-2-5-1.786 3-2.791 3-4 2z"/>
                            </svg>
                            <svg x-show="i >= index && step.key === 'ready'" class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <svg x-show="i >= index && step.key === 'served'" class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2M7 2v20M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/>
                            </svg>
                        </div>

                        <div class="pt-0.5">
                            <div class="text-sm font-bold" :class="i <= index ? 'text-stone-900' : 'text-stone-400'" x-text="step.label"></div>
                            <div x-show="i === index" class="mt-0.5 text-xs font-medium text-saffron-600" x-text="step.hint"></div>
                        </div>
                    </li>
                </template>
            </ol>
        </div>
    </div>

    {{-- Items Summary --}}
    <div class="card mt-4 p-5">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-bold uppercase tracking-wide text-stone-500">Order Summary</h2>
            <span class="text-xs font-medium text-stone-400">{{ $order->created_at->format('h:i A') }}</span>
        </div>
        <ul class="divide-y divide-stone-100 text-sm">
            @foreach ($order->items as $item)
                <li class="flex items-start justify-between py-2.5">
                    <div>
                        <span class="font-bold text-brand-700">{{ $item->quantity }}×</span>
                        <span class="font-medium text-stone-800">{{ $item->name }}</span>
                        @if($item->notes)<span class="mt-0.5 block text-xs italic text-stone-500">“{{ $item->notes }}”</span>@endif
                    </div>
                    <span class="font-semibold text-stone-800">{{ \App\Models\Setting::money($item->line_total) }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-3 flex items-center justify-between border-t border-stone-100 pt-3">
            <span class="text-sm font-semibold text-stone-600">Total (incl. tax)</span>
            <span class="text-lg font-bold text-stone-900">{{ \App\Models\Setting::money($order->total) }}</span>
        </div>
    </div>

    {{-- Actions --}}
    <div class="mt-4 grid grid-cols-2 gap-3">
        <a href="{{ route('customer.menu', $table) }}" class="btn-light py-3.5 text-center">+ Order more</a>
        <a href="{{ route('customer.bill', $table) }}" class="btn-accent py-3.5 text-center">Checkout &amp; Pay</a>
    </div>
    <p x-show="!paid" class="mt-2.5 text-center text-xs text-stone-500">Keep ordering anytime — pay once at Checkout when you finish.</p>
</div>
@endsection

@push('scripts')
<script>
function tracker() {
    return {
        status: @js($order->status),
        paid: @js($order->payment_status === 'paid'),
        paying: false,
        async pay() {
            this.paying = true;
            try {
                await payWithRazorpay(@js(route('customer.pay.create', $table)), {
                    onPaid: () => { this.paid = true; this.paying = false; },
                    onClose: () => { this.paying = false; },
                });
            } catch (e) { Alpine.store('toast').show(e.message, 'error'); this.paying = false; }
        },
        steps: [
            { key: 'received', label: 'Order received', hint: 'The kitchen has your order' },
            { key: 'preparing', label: 'Preparing', hint: 'Your food is being cooked' },
            { key: 'ready', label: 'Ready', hint: 'Coming to your table now' },
            { key: 'served', label: 'Served', hint: 'Enjoy your meal!' },
        ],
        get index() { return this.steps.findIndex(s => s.key === this.status); },
        start() {
            const tick = async () => {
                if ((this.status === 'served' && this.paid) || this.status === 'cancelled') return;
                try {
                    const r = await api(@js(route('customer.order.live', [$table, $order])));
                    this.paid = r.payment_status === 'paid';
                    if (r.status !== this.status) {
                        this.status = r.status;
                        if (navigator.vibrate) navigator.vibrate(200);
                        Alpine.store('toast').show(r.status_label);
                    }
                } catch (e) {}
                setTimeout(tick, 5000);
            };
            setTimeout(tick, 5000);
        },
    };
}
</script>
@endpush
