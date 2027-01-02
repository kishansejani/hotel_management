@extends('layouts.admin', ['title' => 'Expenses & Net Profit'])

@section('content')
<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Paid Sales ({{ \Carbon\Carbon::parse($from)->format('d-M-Y') }} – {{ \Carbon\Carbon::parse($to)->format('d-M-Y') }})</div>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ \App\Models\Setting::money($totalSales) }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-red-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Total Expenses</div>
                <div class="mt-2 text-2xl font-extrabold text-red-600">{{ \App\Models\Setting::money($totalExpenses) }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-red-50 text-red-600 ring-1 ring-red-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            </span>
        </div>
    </div>
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md {{ $netProfit >= 0 ? 'bg-brand-50/40' : 'bg-red-50/40' }}">
        <div class="absolute inset-x-0 top-0 h-1 {{ $netProfit >= 0 ? 'bg-brand-600' : 'bg-red-600' }}"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider {{ $netProfit >= 0 ? 'text-brand-700' : 'text-red-700' }}">Net Profit</div>
                <div class="mt-2 text-2xl font-extrabold {{ $netProfit >= 0 ? 'text-brand-800' : 'text-red-700' }}">{{ \App\Models\Setting::money($netProfit) }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl {{ $netProfit >= 0 ? 'bg-brand-100 text-brand-700 ring-1 ring-brand-200' : 'bg-red-100 text-red-700 ring-1 ring-red-200' }}">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </span>
        </div>
    </div>
</div>

<div class="grid gap-6 lg:grid-cols-3" x-data="{ editing: null }">
    <form method="POST" action="{{ route('admin.expenses.store') }}" class="card h-fit space-y-4 p-5">
        @csrf
        <h3 class="font-bold text-stone-900">Add expense</h3>
        <div>
            <label class="label">Title / Description</label>
            <input name="title" required class="input" placeholder="e.g. Fresh Vegetables & Dairy">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="label">Category</label>
                <x-select name="category" :options="array_combine(\App\Models\Expense::CATEGORIES, \App\Models\Expense::CATEGORIES)" value="Groceries & Vegetables" />
            </div>
            <div>
                <label class="label">Amount (Rs)</label>
                <input name="amount" type="number" step="0.01" min="0.01" required class="input" placeholder="1500">
            </div>
        </div>
        <div>
            <label class="label">Date</label>
            <input name="expense_date" type="date" value="{{ now()->toDateString() }}" required class="input">
        </div>
        <div>
            <label class="label">Notes (optional)</label>
            <textarea name="notes" rows="2" class="input" placeholder="Vendor or bill reference"></textarea>
        </div>
        <button class="btn-primary w-full">Save expense</button>
    </form>

    <div class="lg:col-span-2"
         x-data="smartTable('expenses', [
            { key: 'date', label: 'Date' },
            { key: 'title', label: 'Title' },
            { key: 'category', label: 'Category' },
            { key: 'amount', label: 'Amount' },
         ])">
        <form method="GET" class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <input type="date" name="from" value="{{ $from }}" class="input w-auto py-1.5 text-xs">
                <span class="text-xs text-stone-400">to</span>
                <input type="date" name="to" value="{{ $to }}" class="input w-auto py-1.5 text-xs">
                <button class="btn-light btn-sm">Filter</button>
            </div>
            <x-table-columns />
        </form>

        <div class="card overflow-x-auto">
            <table class="table-basic">
                <thead>
                    <tr>
                        <x-th-sort col="date" :index="0" label="Date" />
                        <x-th-sort col="title" :index="1" label="Title" />
                        <x-th-sort col="category" :index="2" label="Category" />
                        <x-th-sort col="amount" :index="3" label="Amount" />
                        <th class="w-24 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody x-ref="tbody">
                @forelse ($expenses as $e)
                    <tr data-row>
                        <td x-show="isVisible('date')" data-sort="{{ $e->expense_date->format('Y-m-d') }}" class="text-xs text-stone-500 whitespace-nowrap">
                            {{ $e->expense_date->format('d-M-Y') }}
                        </td>
                        <td x-show="isVisible('title')" data-sort="{{ $e->title }}">
                            <div class="font-semibold text-stone-900">{{ $e->title }}</div>
                            @if ($e->notes)
                                <div class="text-xs text-stone-400">{{ $e->notes }}</div>
                            @endif
                        </td>
                        <td x-show="isVisible('category')" data-sort="{{ $e->category }}">
                            <span class="badge bg-stone-100 text-stone-700">{{ $e->category }}</span>
                        </td>
                        <td x-show="isVisible('amount')" data-sort="{{ $e->amount }}" class="font-bold text-red-600 whitespace-nowrap">
                            {{ \App\Models\Setting::money($e->amount) }}
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                        @click="editing = { id: {{ $e->id }}, title: @js($e->title), category: @js($e->category), amount: {{ (float) $e->amount }}, expense_date: @js($e->expense_date->format('Y-m-d')), notes: @js($e->notes ?? '') }"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-stone-600 ring-1 ring-stone-200 transition hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-200"
                                        title="Edit">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button type="button"
                                        @click="confirmForm(document.getElementById('del-exp-{{ $e->id }}'), { title: 'Delete expense?', text: @js($e->title), confirmText: 'Delete', danger: true })"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 ring-1 ring-red-100 transition hover:bg-red-50 hover:ring-red-200"
                                        title="Delete">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                            <form id="del-exp-{{ $e->id }}" method="POST" action="{{ route('admin.expenses.destroy', $e) }}" class="hidden">@csrf @method('DELETE')</form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-stone-500">No expenses recorded in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Edit Expense Modal --}}
    <div x-show="editing" x-cloak @keydown.escape.window="editing = null" @click.self="editing = null"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
        <template x-if="editing">
            <form method="POST" :action="@js(url('admin/expenses')) + '/' + editing.id" class="card w-full max-w-md space-y-4 bg-white p-6 shadow-2xl">
                @csrf @method('PUT')
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-stone-900">Edit expense</h3>
                    <button type="button" @click="editing = null" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700">✕</button>
                </div>
                <div>
                    <label class="label">Title / Description</label>
                    <input name="title" x-model="editing.title" required class="input">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Category</label>
                        <select name="category" x-model="editing.category" class="input">
                            @foreach (\App\Models\Expense::CATEGORIES as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Amount (Rs)</label>
                        <input name="amount" type="number" step="0.01" min="0.01" x-model="editing.amount" required class="input">
                    </div>
                </div>
                <div>
                    <label class="label">Date</label>
                    <input name="expense_date" type="date" x-model="editing.expense_date" required class="input">
                </div>
                <div>
                    <label class="label">Notes (optional)</label>
                    <textarea name="notes" rows="2" x-model="editing.notes" class="input"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editing = null" class="btn-light">Cancel</button>
                    <button type="submit" class="btn-primary">Save changes</button>
                </div>
            </form>
        </template>
    </div>
</div>
@endsection
