@extends('layouts.admin', ['title' => 'Order #'.$order->order_number])

@section('back')
    <a href="{{ route('admin.orders.index') }}" class="btn-light btn-sm">← Orders</a>
@endsection

@section('actions')
    <button onclick="window.print()" class="btn-light btn-sm inline-flex items-center gap-1.5">
        <svg class="size-4 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        Print
    </button>
@endsection

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card p-6 lg:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="text-2xl font-bold">#{{ $order->order_number }} · {{ $order->diningTable?->name ?? '—' }}</div>
                <div class="text-sm text-stone-500">
                    {{ $order->created_at->format('d-M-Y, h:i A') }}
                    @if ($order->customer_name)
                        · <span class="font-semibold text-stone-700">{{ $order->customer_name }}</span>
                        @if ($order->customer_phone) ({{ $order->customer_phone }}) @endif
                    @endif
                </div>
            </div>
            <div class="flex gap-2"><x-status :status="$order->status" /><x-status :status="$order->payment_status" /></div>
        </div>
        <table class="table-basic mt-5">
            <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th class="text-right">Total</th></tr></thead>
            <tbody>
            @foreach ($order->items as $i)
                <tr>
                    <td>{{ $i->name }} @if($i->notes)<div class="text-xs italic text-stone-500">“{{ $i->notes }}”</div>@endif</td>
                    <td>{{ $i->quantity }}</td>
                    <td>{{ $m($i->price) }}</td>
                    <td class="text-right">{{ $m($i->line_total) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="ml-auto mt-4 w-64 space-y-1 text-sm">
            <div class="flex justify-between"><span class="text-stone-500">Subtotal</span><span>{{ $m($order->subtotal) }}</span></div>
            <div class="flex justify-between"><span class="text-stone-500">Tax</span><span>{{ $m($order->tax) }}</span></div>
            <div class="flex justify-between border-t pt-2 text-lg font-bold"><span>Total</span><span>{{ $m($order->total) }}</span></div>
        </div>
        @if ($order->notes)
            <div class="mt-4 rounded-xl bg-saffron-50 p-3 text-sm"><b>Customer note:</b> {{ $order->notes }}</div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Status</h3>
            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex gap-2">
                @csrf
                <x-select name="status" :options="\App\Models\Order::STATUSES" :value="$order->status" placeholder="" class="flex-1" />
                <button class="btn-primary">Update</button>
            </form>
            <ol class="mt-4 space-y-2 text-sm text-stone-600">
                <li class="flex items-center gap-2"><span class="size-2 rounded-full bg-brand-500"></span> Received: {{ $order->created_at->format('h:i A') }}</li>
                <li class="flex items-center gap-2"><span class="size-2 rounded-full {{ $order->preparing_at ? 'bg-saffron-500' : 'bg-stone-200' }}"></span> Preparing: {{ $order->preparing_at?->format('h:i A') ?? '–' }}</li>
                <li class="flex items-center gap-2"><span class="size-2 rounded-full {{ $order->ready_at ? 'bg-sky-500' : 'bg-stone-200' }}"></span> Ready: {{ $order->ready_at?->format('h:i A') ?? '–' }}</li>
                <li class="flex items-center gap-2"><span class="size-2 rounded-full {{ $order->served_at ? 'bg-green-600' : 'bg-stone-200' }}"></span> Served: {{ $order->served_at?->format('h:i A') ?? '–' }}</li>
            </ol>
        </div>

        <div class="card p-5" x-data="{ method: '{{ $order->payment_method ?: 'cash' }}', cashAmount: '{{ round((float) $order->total / 2, 2) }}', total: {{ (float) $order->total }} }">
            <h3 class="mb-3 font-bold">Payment</h3>
            @if ($order->payment_status === 'paid')
                <div class="flex items-start gap-2 text-sm text-brand-700">
                    <svg class="mt-0.5 size-4 shrink-0 text-brand-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div>
                        Paid via <b>{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? $order->payment_method }}</b> at {{ $order->paid_at?->format('h:i A') }}
                        @if ($order->payment_method === 'split')
                            <div class="mt-1 text-xs text-stone-600">Cash: <b>{{ $m($order->cash_amount) }}</b> · Online: <b>{{ $m($order->online_amount) }}</b></div>
                        @endif
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('admin.orders.paid', $order) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="label">Method</label>
                        <select name="method" x-model="method" class="input">
                            @foreach (\App\Models\Order::PAYMENT_METHODS as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="method === 'split'" x-cloak class="rounded-xl bg-stone-50 p-3 ring-1 ring-stone-200 space-y-2">
                        <div>
                            <label class="label">Cash Amount</label>
                            <input type="number" step="0.01" min="0" :max="total" name="cash_amount" x-model="cashAmount" class="input">
                        </div>
                        <div class="flex justify-between text-xs font-semibold text-stone-600">
                            <span>Online Amount:</span>
                            <span class="text-sky-700" x-text="money(Math.max(0, total - Number(cashAmount || 0)))"></span>
                        </div>
                    </div>
                    <button class="btn-primary w-full">Mark as paid</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
