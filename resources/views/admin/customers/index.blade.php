@extends('layouts.admin', ['title' => 'Customers'])

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp

{{-- KPI Summary Cards --}}
<div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-brand-600"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Total Customers</div>
                <div class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $totalCustomers }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-5-3.9M9 20H2v-2a4 4 0 015-3.9m10-6.1a3 3 0 11-6 0 3 3 0 016 0zM9 8a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-saffron-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Today's Customers</div>
                <div class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $todayCustomers }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-saffron-50 text-saffron-600 ring-1 ring-saffron-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Customer Orders</div>
                <div class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $totalCustomerOrders }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-emerald-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Total Bill Amount</div>
                <div class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $m($totalCustomerBill) }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>
</div>

<div x-data="smartTable('customers', [
    { key: 'date', label: 'Date' },
    { key: 'table', label: 'Table' },
    { key: 'name', label: 'Customer Name' },
    { key: 'phone', label: 'Mobile Number' },
    { key: 'orders', label: 'Orders' },
    { key: 'bill', label: 'Total Bill' },
])">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Search name or mobile…" class="input w-56">
            <x-select name="table"
                      :options="$tables->pluck('name', 'id')->all()"
                      :value="request('table')"
                      placeholder="All tables"
                      :auto-submit="true"
                      class="w-36" />
            <input type="date" name="date" value="{{ request('date') }}" class="input w-40 py-2" onchange="this.form.submit()">
            <button class="btn-light">Filter</button>
            @if (request()->hasAny(['q', 'table', 'date']))
                <a href="{{ route('admin.customers') }}" class="btn-light btn-sm">Clear</a>
            @endif
        </form>

        <x-table-columns />
    </div>

    <div class="card overflow-x-auto">
        <table class="table-basic">
            <thead>
                <tr>
                    <x-th-sort col="date" :index="0" label="Date" />
                    <x-th-sort col="table" :index="1" label="Table" />
                    <x-th-sort col="name" :index="2" label="Customer Name" />
                    <x-th-sort col="phone" :index="3" label="Mobile Number" />
                    <x-th-sort col="orders" :index="4" label="Orders" />
                    <x-th-sort col="bill" :index="5" label="Total Bill" />
                </tr>
            </thead>
            <tbody x-ref="tbody">
            @forelse ($visits as $v)
                <tr data-row>
                    <td x-show="isVisible('date')" data-sort="{{ $v->visit_date }}" class="whitespace-nowrap text-stone-500">
                        {{ \Carbon\Carbon::parse($v->visit_date)->format('d M Y') }}
                    </td>
                    <td x-show="isVisible('table')" class="font-medium text-stone-800">{{ $v->table_name }}</td>
                    <td x-show="isVisible('name')" class="font-semibold text-stone-900">{{ $v->name }}</td>
                    <td x-show="isVisible('phone')" class="font-mono text-xs text-stone-600">{{ $v->phone }}</td>
                    <td x-show="isVisible('orders')" data-sort="{{ $v->orders_count }}">
                        <span class="badge bg-brand-50 text-brand-700">{{ $v->orders_count }} {{ Str::plural('order', $v->orders_count) }}</span>
                    </td>
                    <td x-show="isVisible('bill')" data-sort="{{ $v->total_bill }}" class="font-bold text-stone-900">{{ $m($v->total_bill) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-stone-500">No customers recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $visits->links() }}</div>
@endsection
