@extends('layouts.admin', ['title' => $table->name])

@section('actions')
    <a href="{{ route('admin.tables.index') }}" class="btn-light btn-sm">← Tables</a>
@endsection

@section('content')
<div x-data="smartTable('table_orders', [
    { key: 'order', label: 'Order' },
    { key: 'items', label: 'Items' },
    { key: 'status', label: 'Status' },
    { key: 'payment', label: 'Payment' },
    { key: 'total', label: 'Total' },
    { key: 'time', label: 'Time' },
])">
    <div class="mb-3 flex items-center justify-between">
        <div class="text-xs font-medium text-stone-500">Latest orders first · Click any column header to sort</div>
        <x-table-columns />
    </div>

    <div class="card overflow-x-auto">
        <table class="table-basic">
            <thead>
                <tr>
                    <x-th-sort col="order" :index="0" label="Order" />
                    <x-th-sort col="items" :index="1" label="Items" />
                    <x-th-sort col="status" :index="2" label="Status" />
                    <x-th-sort col="payment" :index="3" label="Payment" />
                    <x-th-sort col="total" :index="4" label="Total" />
                    <x-th-sort col="time" :index="5" label="Time" />
                </tr>
            </thead>
            <tbody x-ref="tbody">
            @forelse ($table->orders as $o)
                <tr data-row>
                    <td x-show="isVisible('order')" data-sort="{{ $o->order_number }}">
                        <a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-brand-700 hover:underline">#{{ $o->order_number }}</a>
                    </td>
                    <td x-show="isVisible('items')" class="max-w-xs truncate text-stone-600">{{ $o->items->map(fn($i) => $i->quantity.'× '.$i->name)->implode(', ') }}</td>
                    <td x-show="isVisible('status')" data-sort="{{ $o->status }}"><x-status :status="$o->status" /></td>
                    <td x-show="isVisible('payment')" data-sort="{{ $o->payment_status }}"><x-status :status="$o->payment_status" /></td>
                    <td x-show="isVisible('total')" data-sort="{{ $o->total }}" class="font-semibold">{{ \App\Models\Setting::money($o->total) }}</td>
                    <td x-show="isVisible('time')" data-sort="{{ $o->created_at->timestamp }}" class="whitespace-nowrap text-stone-500">{{ $o->created_at->format('d M, h:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-stone-500">No orders for this table yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
