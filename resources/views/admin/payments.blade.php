@extends('layouts.admin', ['title' => 'Payments'])

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp

{{-- Period, Date Range & Method Filters --}}
<div class="card mb-6 p-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3">
            <div class="inline-flex rounded-xl bg-stone-100 p-1">
                @foreach (['today' => 'Today', 'week' => 'Last Week', 'month' => 'Last Month', 'all' => 'All Time'] as $k => $label)
                    <a href="{{ route('admin.payments', array_filter(['period' => $k, 'method' => $method])) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $period === $k ? 'bg-brand-600 text-white shadow-xs' : 'text-stone-600 hover:bg-white hover:text-stone-900' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.payments') }}" class="flex flex-wrap items-end gap-2">
                @if ($method)<input type="hidden" name="method" value="{{ $method }}">@endif
                <div>
                    <label class="label">From Date</label>
                    <input type="date" name="from" value="{{ $hasCustom && $from ? $from->toDateString() : '' }}" class="input w-40 py-2">
                </div>
                <div>
                    <label class="label">To Date</label>
                    <input type="date" name="to" value="{{ $hasCustom && $to ? $to->toDateString() : '' }}" class="input w-40 py-2">
                </div>
                <button type="submit" class="btn-primary btn-sm py-2.5">Filter</button>
                @if ($hasCustom)
                    <a href="{{ route('admin.payments', array_filter(['method' => $method])) }}" class="btn-light btn-sm py-2.5">Reset</a>
                @endif
            </form>
        </div>

        <form method="GET" action="{{ route('admin.payments') }}" class="flex items-center gap-2">
            @if ($hasCustom)
                <input type="hidden" name="from" value="{{ $from?->toDateString() }}">
                <input type="hidden" name="to" value="{{ $to?->toDateString() }}">
            @else
                <input type="hidden" name="period" value="{{ $period }}">
            @endif
            <x-select name="method"
                      :options="['cash' => 'Cash / Counter', 'online' => 'Online', 'split' => 'Cash + Online']"
                      :value="$method"
                      placeholder="All methods"
                      :auto-submit="true"
                      class="w-44" />
        </form>
    </div>
</div>

{{-- Designed KPI Summary Cards --}}
<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-brand-600"></div>
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-stone-400">Total Received</span>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $m($grandTotal) }}</div>
                <div class="mt-1 text-xs font-medium text-brand-700">{{ $paidCount }} paid orders</div>
            </div>
            <span class="grid size-11 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-saffron-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-stone-400">Cash Received</span>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $m($cashTotal) }}</div>
                <div class="mt-1 text-xs font-medium text-stone-500">Table &amp; Counter</div>
            </div>
            <span class="grid size-11 place-items-center rounded-2xl bg-saffron-50 text-saffron-600 ring-1 ring-saffron-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-stone-400">Online Received</span>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $m($onlineTotal) }}</div>
                <div class="mt-1 text-xs font-medium text-sky-700">UPI / Card / Netbanking</div>
            </div>
            <span class="grid size-11 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 {{ $pendingCount > 0 ? 'bg-amber-500' : 'bg-emerald-500' }}"></div>
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-stone-400">Pending Bills</span>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $m($pendingTotal) }}</div>
                <div class="mt-1 text-xs font-medium {{ $pendingCount > 0 ? 'text-amber-700' : 'text-emerald-700' }}">
                    {{ $pendingCount > 0 ? $pendingCount . ' unpaid order(s)' : 'All bills settled' }}
                </div>
            </div>
            <span class="grid size-11 place-items-center rounded-2xl {{ $pendingCount > 0 ? 'bg-amber-50 text-amber-600 ring-1 ring-amber-100' : 'bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100' }}">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>
</div>

{{-- Payments History Table with Sorting & Column Picker --}}
<div x-data="smartTable('payments', [
    { key: 'date', label: 'Date' },
    { key: 'order', label: 'Order' },
    { key: 'table', label: 'Table' },
    { key: 'customer', label: 'Customer' },
    { key: 'amount', label: 'Amount' },
    { key: 'method', label: 'Method' },
    { key: 'breakdown', label: 'Cash / Online' },
])">
    <div class="mb-3 flex items-center justify-between">
       
        <x-table-columns />
    </div>

    <div class="card overflow-x-auto">
        <table class="table-basic">
            <thead>
                <tr>
                    <x-th-sort col="date" :index="0" label="Date" />
                    <x-th-sort col="order" :index="1" label="Order" />
                    <x-th-sort col="table" :index="2" label="Table" />
                    <x-th-sort col="customer" :index="3" label="Customer" />
                    <x-th-sort col="amount" :index="4" label="Amount" />
                    <x-th-sort col="method" :index="5" label="Method" />
                    <x-th-sort col="breakdown" :index="6" label="Cash / Online" />
                </tr>
            </thead>
            <tbody x-ref="tbody">
            @forelse ($orders as $o)
                @php
                    $paidAt = $o->paid_at ?? $o->created_at;
                    if ($o->payment_method === 'split') {
                        $cAmt = (float) ($o->cash_amount ?? 0);
                        $oAmt = (float) ($o->online_amount ?? max(0, (float) $o->total - $cAmt));
                    } elseif ($o->payment_method === 'online') {
                        $cAmt = 0; $oAmt = (float) $o->total;
                    } else {
                        $cAmt = (float) $o->total; $oAmt = 0;
                    }
                @endphp
                <tr data-row>
                    <td x-show="isVisible('date')" data-sort="{{ $paidAt->timestamp }}" class="whitespace-nowrap text-stone-500">{{ $paidAt->format('d-M-Y, h:i A') }}</td>
                    <td x-show="isVisible('order')" data-sort="{{ $o->order_number }}">
                        <a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-brand-700 hover:underline">#{{ $o->order_number }}</a>
                    </td>
                    <td x-show="isVisible('table')">{{ $o->diningTable?->name ?? '–' }}</td>
                    <td x-show="isVisible('customer')" data-sort="{{ $o->customer_name ?? '' }}">
                        @if ($o->customer_name)
                            <div class="font-medium text-stone-800">{{ $o->customer_name }}</div>
                            @if ($o->customer_phone)<div class="text-[11px] text-stone-400">{{ $o->customer_phone }}</div>@endif
                        @else
                            <span class="text-stone-400">–</span>
                        @endif
                    </td>
                    <td x-show="isVisible('amount')" data-sort="{{ $o->total }}" class="font-semibold text-stone-900">{{ $m($o->total) }}</td>
                    <td x-show="isVisible('method')">
                        @if ($o->payment_method === 'online')
                            <span class="badge bg-sky-50 text-sky-700">Online</span>
                        @elseif ($o->payment_method === 'split')
                            <span class="badge bg-purple-50 text-purple-700">Cash + Online</span>
                        @elseif ($o->payment_method === 'counter')
                            <span class="badge bg-saffron-50 text-saffron-700">Counter (Cash)</span>
                        @else
                            <span class="badge bg-brand-50 text-brand-700">Cash at Table</span>
                        @endif
                    </td>
                    <td x-show="isVisible('breakdown')" data-sort="{{ $cAmt }}" class="text-xs">
                        @if ($cAmt > 0)<span class="font-medium text-stone-700">Cash: {{ $m($cAmt) }}</span>@endif
                        @if ($cAmt > 0 && $oAmt > 0)<span class="mx-1 text-stone-300">|</span>@endif
                        @if ($oAmt > 0)<span class="font-medium text-sky-700">Online: {{ $m($oAmt) }}</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-stone-500">No payments found for this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection
