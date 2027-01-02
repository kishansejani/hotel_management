@extends('layouts.admin', ['title' => 'Orders'])

@section('actions')
    <a href="{{ route('admin.orders.pdf', request()->query()) }}"
       class="btn-primary btn-sm inline-flex items-center gap-1.5">
        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Download PDF
    </a>
@endsection

@section('content')
<div x-data="smartTable('orders', [
    { key: 'order', label: 'Order' },
    { key: 'table', label: 'Table' },
    { key: 'customer', label: 'Customer' },
    { key: 'items', label: 'Items' },
    { key: 'status', label: 'Status' },
    { key: 'payment', label: 'Payment' },
    { key: 'total', label: 'Total' },
    { key: 'time', label: 'Time' },
])">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <x-select name="status"
                      :options="\App\Models\Order::STATUSES"
                      :value="request('status')"
                      placeholder="All status"
                      :auto-submit="true"
                      class="w-40" />

            <x-select name="payment"
                      :options="['unpaid' => 'Unpaid', 'requested' => 'Bill requested', 'paid' => 'Paid']"
                      :value="request('payment')"
                      placeholder="Any payment"
                      :auto-submit="true"
                      class="w-40" />

            <x-select name="table"
                      :options="$tables->pluck('name', 'id')->all()"
                      :value="request('table')"
                      placeholder="All tables"
                      :auto-submit="true"
                      class="w-36" />

            <input type="date" name="from" value="{{ request('from', request('date')) }}" title="From Date" class="input w-36 py-2">
            <span class="text-xs text-stone-400">to</span>
            <input type="date" name="to" value="{{ request('to') }}" title="To Date" class="input w-36 py-2">
            <button type="submit" class="btn-light btn-sm py-2">Filter</button>

            @if (request()->hasAny(['status', 'payment', 'table', 'date', 'from', 'to']))
                <a href="{{ route('admin.orders.index') }}" class="btn-light btn-sm">Clear</a>
            @endif
        </form>

        <x-table-columns />
    </div>

    <div x-data="liveOrders({{ (int) \App\Models\Order::max('id') }})" x-init="start()">
        <div x-show="newCount" x-cloak class="mb-3 flex items-center justify-between rounded-xl bg-saffron-50 px-4 py-2.5 text-sm ring-1 ring-saffron-100">
            <span class="font-semibold text-saffron-600">New orders arrived</span>
            <button onclick="location.reload()" class="btn-accent btn-sm">Refresh</button>
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="table-basic">
            <thead>
                <tr>
                    <x-th-sort col="order" :index="0" label="Order" />
                    <x-th-sort col="table" :index="1" label="Table" />
                    <x-th-sort col="customer" :index="2" label="Customer" />
                    <x-th-sort col="items" :index="3" label="Items" />
                    <x-th-sort col="status" :index="4" label="Status" />
                    <x-th-sort col="payment" :index="5" label="Payment" />
                    <x-th-sort col="total" :index="6" label="Total" />
                    <x-th-sort col="time" :index="7" label="Time" />
                    <th class="w-16 text-right">Action</th>
                </tr>
            </thead>
            <tbody x-ref="tbody">
            @forelse ($orders as $o)
                <tr data-row>
                    <td x-show="isVisible('order')" data-sort="{{ $o->order_number }}">
                        <a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-brand-700 hover:underline">#{{ $o->order_number }}</a>
                    </td>
                    <td x-show="isVisible('table')">{{ $o->diningTable?->name ?? '—' }}</td>
                    <td x-show="isVisible('customer')" data-sort="{{ $o->customer_name ?? '' }}">
                        @if ($o->customer_name)
                            <div class="font-medium text-stone-800">{{ $o->customer_name }}</div>
                            @if ($o->customer_phone)<div class="text-[11px] text-stone-400">{{ $o->customer_phone }}</div>@endif
                        @else
                            <span class="text-stone-400">–</span>
                        @endif
                    </td>
                    <td x-show="isVisible('items')" class="max-w-[260px] truncate text-stone-600">{{ $o->items->map(fn($i) => $i->quantity.'× '.$i->name)->implode(', ') }}</td>
                    <td x-show="isVisible('status')" data-sort="{{ $o->status }}">
                        <form method="POST" action="{{ route('admin.orders.status', $o) }}">
                            @csrf
                            <x-select name="status"
                                      :options="\App\Models\Order::STATUSES"
                                      :value="$o->status"
                                      placeholder=""
                                      size="sm"
                                      :auto-submit="true"
                                      class="w-36" />
                        </form>
                    </td>
                    <td x-show="isVisible('payment')" data-sort="{{ $o->payment_status }}">
                        <x-status :status="$o->payment_status" />
                        @if ($o->payment_method)<div class="mt-0.5 text-[11px] text-stone-500">{{ \App\Models\Order::PAYMENT_METHODS[$o->payment_method] ?? $o->payment_method }}</div>@endif
                    </td>
                    <td x-show="isVisible('total')" data-sort="{{ $o->total }}" class="font-semibold">{{ \App\Models\Setting::money($o->total) }}</td>
                    <td x-show="isVisible('time')" data-sort="{{ $o->created_at->timestamp }}" class="whitespace-nowrap text-stone-500">{{ $o->created_at->format('d-M-Y, h:i A') }}</td>
                    <td class="text-right">
                        <a href="{{ route('admin.orders.show', $o) }}"
                           class="inline-flex size-8 items-center justify-center rounded-lg text-stone-500 ring-1 ring-stone-200 transition hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-200"
                           title="View order">
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-10 text-center text-stone-500">No orders found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $orders->links() }}</div>
@endsection

@push('scripts')
<script>
function liveOrders(latest) {
    return {
        newCount: 0,
        start() {
            setInterval(async () => {
                try {
                    const r = await api(@js(route('admin.orders.feed')));
                    if (r.latest_id > latest) { this.newCount = r.latest_id - latest; latest = r.latest_id; }
                } catch (e) {}
            }, 8000);
        },
    };
}
</script>
@endpush
