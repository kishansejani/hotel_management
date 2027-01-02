@extends('layouts.admin', ['title' => 'Dashboard'])

@section('actions')
    <a href="{{ route('admin.tables.print') }}" target="_blank" class="btn-light btn-sm">
        <svg class="size-4 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        Print QR codes
    </a>
@endsection

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp

{{-- Stats --}}
<div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    @foreach ([
        ['Orders today', $stats['orders_today'], 'bg-brand-600', 'bg-brand-50 text-brand-600 ring-brand-100', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4', route('admin.orders.index', ['date' => today()->toDateString()])],
        ['Tables', $stats['tables'], 'bg-saffron-500', 'bg-saffron-50 text-saffron-600 ring-saffron-100', 'M4 6h16M4 10h16M8 10v8M16 10v8M6 18h4M14 18h4', route('admin.tables.index')],
        ['Staff', $stats['staff'], 'bg-sky-500', 'bg-sky-50 text-sky-600 ring-sky-100', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75', route('admin.staff.index')],
        ['Menu items', $stats['menu_items'], 'bg-emerald-500', 'bg-emerald-50 text-emerald-600 ring-emerald-100', 'M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2M7 2v20M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7', route('admin.menu.index')],
    ] as [$label, $value, $barClass, $iconClass, $iconPath, $href])
        <a href="{{ $href }}" class="card relative flex items-center justify-between gap-4 overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-brand-200">
            <div class="absolute inset-x-0 top-0 h-1 {{ $barClass }}"></div>
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">{{ $label }}</div>
                <div class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $value }}</div>
            </div>
            <span class="grid size-12 shrink-0 place-items-center rounded-2xl ring-1 {{ $iconClass }}">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $iconPath }}"/></svg>
            </span>
        </a>
    @endforeach
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    {{-- Sales chart --}}
    <div class="card p-6 xl:col-span-2">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <div class="text-sm text-stone-500">Today's sales</div>
                <div class="text-3xl font-bold text-stone-900">{{ $m($todaySales) }}</div>
            </div>
            @if (! is_null($growth))
                <span class="badge {{ $growth >= 0 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600' }} text-sm">
                    {{ $growth >= 0 ? '▲' : '▼' }} {{ abs($growth) }}% vs yesterday (same time)
                </span>
            @endif
        </div>
        <div class="mt-4 h-64"><canvas id="salesChart"></canvas></div>
        <a href="{{ route('admin.sales') }}" class="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:underline">
            <span>Full sales report</span>
            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
    </div>

    {{-- Side panel --}}
    <div class="space-y-6" x-data="{ showTopModal: false }">
        <div class="card p-5">
            <h3 class="inline-flex items-center gap-2 font-bold text-stone-900">
                <span class="grid size-7 place-items-center rounded-lg bg-brand-50 text-brand-600">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </span>
                <span>Quick look</span>
            </h3>
            <dl class="mt-3 space-y-2.5 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-stone-500">Average rating</dt>
                    <dd class="inline-flex items-center gap-1 font-semibold text-stone-900">
                        <svg class="size-4 text-saffron-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        <span>{{ $avgRating ?: '–' }}</span>
                    </dd>
                </div>
                <div class="flex justify-between"><dt class="text-stone-500">Items switched off</dt><dd class="font-semibold text-stone-900">{{ $unavailable }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Live orders</dt><dd class="font-semibold text-stone-900">{{ $liveOrders->count() }}</dd></div>
            </dl>
        </div>

        {{-- Top items (7 days) - clickable to open full list --}}
        <div @click="showTopModal = true"
             class="card cursor-pointer p-5 transition hover:ring-brand-300"
             title="Click to view full 7-day top items list">
            <div class="flex items-center justify-between">
                <h3 class="inline-flex items-center gap-2 font-bold text-stone-900">
                    <span class="grid size-7 place-items-center rounded-lg bg-saffron-50 text-saffron-500">
                        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    </span>
                    <span>Top items (7 days)</span>
                </h3>
                <span class="text-xs font-semibold text-brand-600">View list →</span>
            </div>
            @forelse ($topItems->take(5) as $t)
                <div class="mt-2.5 flex items-center justify-between text-sm">
                    <span class="truncate pr-2 font-medium text-stone-700">{{ $t->name }}</span>
                    <span class="shrink-0 rounded-full bg-stone-100 px-2 py-0.5 text-xs font-semibold text-stone-600">{{ $t->qty }} sold</span>
                </div>
            @empty
                <p class="mt-3 text-sm text-stone-400">No items ordered in the last 7 days.</p>
            @endforelse
        </div>

        {{-- Modal: Full Top Items (7 days) --}}
        <div x-show="showTopModal" x-cloak
             @keydown.escape.window="showTopModal = false"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs"
             @click.self="showTopModal = false">
            <div class="card flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
                    <div>
                        <h3 class="text-base font-bold text-stone-900">Most Ordered Items (Last 7 Days)</h3>
                        <p class="text-xs text-stone-500">Ranked by total quantity ordered by customers</p>
                    </div>
                    <button type="button" @click="showTopModal = false" class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="overflow-y-auto p-2">
                    <table class="table-basic">
                        <thead><tr><th>#</th><th>Item</th><th class="text-right">Qty Sold</th><th class="text-right">Revenue</th></tr></thead>
                        <tbody>
                        @forelse ($topItems as $i => $t)
                            <tr>
                                <td class="w-10 text-xs font-bold text-stone-400">{{ $i + 1 }}</td>
                                <td class="font-medium text-stone-800">{{ $t->name }}</td>
                                <td class="text-right font-semibold text-brand-700">{{ $t->qty }}</td>
                                <td class="text-right text-stone-600">{{ $m($t->revenue) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-10 text-center text-stone-400">No orders in the last 7 days.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Live orders --}}
<div class="card mt-6 overflow-hidden">
    <div class="flex items-center justify-between px-5 py-4">
        <h3 class="font-bold text-stone-900">Live orders</h3>
        <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-600 hover:underline">All orders →</a>
    </div>
    <div class="overflow-x-auto">
    <table class="table-basic">
        <thead><tr><th>Order</th><th>Table</th><th>Status</th><th>Total</th><th>Time</th></tr></thead>
        <tbody>
        @forelse ($liveOrders as $o)
            <tr>
                <td><a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-brand-700">#{{ $o->order_number }}</a></td>
                <td>{{ $o->diningTable?->name ?? '—' }}</td>
                <td><x-status :status="$o->status" /></td>
                <td>{{ $m($o->total) }}</td>
                <td class="text-stone-500">{{ $o->created_at->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-8 text-center text-stone-500">No live orders right now.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const d = @js($daily);
    new Chart(document.getElementById('salesChart'), {
        type: 'bar',
        data: {
            labels: d.map(x => x.label),
            datasets: [{ label: 'Sales', data: d.map(x => x.total), backgroundColor: '#2f8a57', borderRadius: 6, maxBarThickness: 42 }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => money(c.raw) } } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => money(v) } }, x: { grid: { display: false } } },
        },
    });
    setTimeout(() => location.reload(), 60000); // refresh live data every minute
});
</script>
@endpush
