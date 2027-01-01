@extends('layouts.admin', ['title' => 'Sales'])

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp

{{-- Filters: Quick Range Dropdown + Single/From-To Date + Export --}}
<div class="card mb-6 p-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3">
            <form method="GET" action="{{ route('admin.sales') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="label">Quick Range</label>
                    <x-select name="days"
                              :options="[
                                  '7' => 'Last Week (7 days)',
                                  '14' => 'Last 14 days',
                                  '30' => 'Last Month (30 days)',
                                  '90' => 'Last 3 Months (90 days)',
                              ]"
                              :value="$hasCustom ? '' : (string) $days"
                              placeholder="Custom Date Range"
                              :auto-submit="true"
                              class="w-52" />
                </div>
            </form>

            <form method="GET" action="{{ route('admin.sales') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="label">From Date (or Single Date)</label>
                    <input type="date" name="from" value="{{ $hasCustom ? $from->toDateString() : '' }}" class="input w-44">
                </div>
                <div>
                    <label class="label">To Date</label>
                    <input type="date" name="to" value="{{ $hasCustom ? $to->toDateString() : '' }}" class="input w-44">
                </div>
                <button type="submit" class="btn-primary">Apply Filter</button>
                @if ($hasCustom)
                    <a href="{{ route('admin.sales') }}" class="btn-light">Reset</a>
                @endif
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.sales.pdf', request()->query()) }}"
               class="btn-light btn-sm inline-flex items-center gap-1.5 py-2.5">
                <svg class="size-4 text-red-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export PDF
            </a>
            <a href="{{ route('admin.sales.excel', request()->query()) }}"
               class="btn-primary btn-sm inline-flex items-center gap-1.5 py-2.5">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export Excel
            </a>
        </div>
    </div>
</div>

<div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-brand-600"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Sales · {{ $periodLabel }}</div>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $m($total) }}</div>
                @if (! is_null($growth))
                    <div class="mt-1 text-xs font-semibold {{ $growth >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $growth >= 0 ? '▲' : '▼' }} {{ abs($growth) }}% vs prev {{ $daysCount }}d</div>
                @endif
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-stone-400"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Previous {{ $daysCount }} days</div>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $m($previous) }}</div>
                <div class="mt-1 text-xs font-medium text-stone-400">Comparison period</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-stone-100 text-stone-600 ring-1 ring-stone-200">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-saffron-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Orders</div>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $orders }}</div>
                <div class="mt-1 text-xs font-medium text-stone-400">Completed &amp; active</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-saffron-50 text-saffron-600 ring-1 ring-saffron-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </span>
        </div>
    </div>

    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Average order</div>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $m($avgOrder) }}</div>
                <div class="mt-1 text-xs font-medium text-sky-700">Per order value</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </span>
        </div>
    </div>
</div>

<div class="mt-4 grid gap-4 sm:grid-cols-2">
    <a href="{{ route('admin.expenses.index', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}" class="card flex items-center justify-between p-5 transition hover:shadow-md">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Expenses · {{ $periodLabel }}</div>
            <div class="mt-1 text-xl font-extrabold text-red-600">{{ $m($expensesTotal ?? 0) }}</div>
        </div>
        <span class="rounded-xl bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 ring-1 ring-red-100">Manage Expenses →</span>
    </a>
    <div class="card flex items-center justify-between p-5 {{ ($netProfit ?? 0) >= 0 ? 'bg-brand-50/50 ring-brand-200' : 'bg-red-50/50 ring-red-200' }}">
        <div>
            <div class="text-xs font-semibold uppercase tracking-wider {{ ($netProfit ?? 0) >= 0 ? 'text-brand-700' : 'text-red-700' }}">Net Profit (Sales − Expenses)</div>
            <div class="mt-1 text-xl font-extrabold {{ ($netProfit ?? 0) >= 0 ? 'text-brand-800' : 'text-red-700' }}">{{ $m($netProfit ?? 0) }}</div>
        </div>
        <span class="grid size-10 place-items-center rounded-xl {{ ($netProfit ?? 0) >= 0 ? 'bg-brand-100 text-brand-700' : 'bg-red-100 text-red-700' }}">
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
        </span>
    </div>
</div>

<div class="card mt-6 p-6">
    <div class="flex items-center justify-between">
        <h3 class="font-bold">Daily sales</h3>
        <span class="text-xs font-medium text-stone-400">{{ $periodLabel }}</span>
    </div>
    <div class="mt-4 h-72"><canvas id="daily"></canvas></div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card overflow-hidden lg:col-span-2">
        <h3 class="px-5 pt-5 font-bold">Top items</h3>
        <table class="table-basic mt-3">
            <thead><tr><th>#</th><th>Item</th><th>Qty sold</th><th class="text-right">Revenue</th></tr></thead>
            <tbody>
            @forelse ($topItems as $i => $t)
                <tr><td class="text-stone-400">{{ $i + 1 }}</td><td class="font-medium">{{ $t->name }}</td><td>{{ $t->qty }}</td><td class="text-right">{{ $m($t->revenue) }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-8 text-center text-stone-500">No items sold in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="space-y-6">
        <div class="card p-5">
            <h3 class="font-bold">Payments received</h3>
            @forelse ($byMethod as $b)
                <div class="mt-2 flex justify-between text-sm">
                    <span>{{ \App\Models\Order::PAYMENT_METHODS[$b->payment_method] ?? ($b->payment_method ?: 'Other') }} ({{ $b->c }})</span>
                    <span class="font-semibold">{{ $m($b->total) }}</span>
                </div>
            @empty
                <p class="mt-2 text-sm text-stone-500">No payments yet.</p>
            @endforelse
        </div>
        <div class="card p-5">
            <h3 class="inline-flex items-center gap-2 font-bold">
                <svg class="size-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                WhatsApp daily report
            </h3>
            <pre class="mt-3 whitespace-pre-wrap rounded-xl bg-[#e7f8e0] p-3 font-sans text-sm text-stone-800">{{ $todayText }}</pre>
            
            <form method="POST" action="{{ route('admin.sales.send') }}" class="mt-3">@csrf
                <button class="btn-primary btn-sm w-full">Send now</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const d = @js($daily);
    new Chart(document.getElementById('daily'), {
        data: {
            labels: d.map(x => x.label),
            datasets: [
                { type: 'bar', label: 'Sales', data: d.map(x => x.total), backgroundColor: '#2f8a57', borderRadius: 5, yAxisID: 'y', maxBarThickness: 36 },
                { type: 'line', label: 'Orders', data: d.map(x => x.orders), borderColor: '#ee8c10', backgroundColor: '#ee8c10', tension: .35, yAxisID: 'y1', pointRadius: 2 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { callbacks: { label: c => c.dataset.label + ': ' + (c.datasetIndex === 0 ? money(c.raw) : c.raw) } } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => money(v) } },
                y1: { beginAtZero: true, position: 'right', grid: { display: false } },
                x: { grid: { display: false } },
            },
        },
    });
});
</script>
@endpush
