@extends('layouts.admin', ['title' => 'Menu & Prices'])

@section('actions')
    <a href="{{ route('admin.menu.pdf') }}" class="btn-light btn-sm inline-flex items-center gap-1.5">
        <svg class="size-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Download Table Menu (PDF)
    </a>
    <a href="{{ route('admin.menu.create') }}" class="btn-primary btn-sm">+ Add item</a>
@endsection

@section('content')
<div x-data="smartTable('menu', [
    { key: 'item', label: 'Item' },
    { key: 'category', label: 'Category' },
    { key: 'price', label: 'Price' },
    { key: 'stock', label: 'Stock' },
    { key: 'available', label: 'Available' },
])">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Search item…" class="input w-56">
            <x-select name="category"
                      :options="$categories->pluck('name', 'id')->all()"
                      :value="request('category')"
                      placeholder="All categories"
                      :auto-submit="true"
                      class="w-48" />
            <button class="btn-light">Filter</button>
        </form>

        <x-table-columns />
    </div>

    <div class="card overflow-x-auto">
        <table class="table-basic">
            <thead>
                <tr>
                    <x-th-sort col="item" :index="0" label="Item" />
                    <x-th-sort col="category" :index="1" label="Category" />
                    <x-th-sort col="price" :index="2" label="Price" />
                    <x-th-sort col="stock" :index="3" label="Stock" />
                    <x-th-sort col="available" :index="4" label="Available" />
                    <th class="w-24 text-right">Actions</th>
                </tr>
            </thead>
            <tbody x-ref="tbody">
            @forelse ($items as $item)
                <tr data-row x-data="{ on: {{ $item->is_available ? 'true' : 'false' }} }">
                    <td x-show="isVisible('item')" data-sort="{{ $item->name }}">
                        <div class="flex items-center gap-3">
                            <div class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-lg bg-stone-100 text-stone-400">
                                @if ($item->image_url)
                                    <img src="{{ $item->image_url }}" class="size-full object-cover">
                                @else
                                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 002-2V2M7 2v20M21 15V2a5 5 0 00-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"/></svg>
                                @endif
                            </div>
                            <div>
                                <div class="flex items-center gap-1.5 font-semibold text-stone-900">
                                    <span class="size-2 rounded-full bg-green-600"></span>{{ $item->name }}
                                </div>
                                <div class="text-xs text-stone-500">{{ collect([$item->prep_time, $item->spice_level])->filter()->implode(' · ') }}</div>
                            </div>
                        </div>
                    </td>
                    <td x-show="isVisible('category')">{{ $item->category->name }}</td>
                    <td x-show="isVisible('price')" data-sort="{{ $item->price }}" class="font-semibold">{{ \App\Models\Setting::money($item->price) }}</td>
                    <td x-show="isVisible('stock')" data-sort="{{ is_null($item->stock) ? 999999 : $item->stock }}">
                        @if (is_null($item->stock)) <span class="text-stone-400">∞</span>
                        @else <span class="{{ $item->isLowStock() ? 'font-semibold text-red-600' : '' }}">{{ $item->stock }}</span>
                        @endif
                    </td>
                    <td x-show="isVisible('available')" data-sort="{{ $item->is_available ? 1 : 0 }}">
                        <button type="button" @click="api(@js(route('admin.menu.toggle', $item)), 'POST').then(r => { on = r.is_available; $store.toast.show(@js($item->name) + (on ? ' is available' : ' is not available')) })"
                                class="relative inline-flex h-6 w-11 items-center rounded-full transition" :class="on ? 'bg-brand-500' : 'bg-stone-300'">
                            <span class="inline-block size-5 rounded-full bg-white shadow transition" :class="on ? 'translate-x-5.5' : 'translate-x-0.5'"></span>
                        </button>
                        <span class="ml-1 text-xs" :class="on ? 'text-brand-700' : 'text-stone-500'" x-text="on ? 'ON' : 'Not available'"></span>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5">
                            <a href="{{ route('admin.menu.edit', $item) }}"
                               class="inline-flex size-8 items-center justify-center rounded-lg text-stone-600 ring-1 ring-stone-200 transition hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-200"
                               title="Edit">
                                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </a>
                            <form method="POST" action="{{ route('admin.menu.destroy', $item) }}" class="inline">
                                @csrf @method('DELETE')
                                <button type="button"
                                        @click="confirmForm($el.closest('form'), { title: 'Delete item?', text: @js($item->name) + ' will be permanently removed.', confirmText: 'Delete', danger: true })"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 ring-1 ring-red-100 transition hover:bg-red-50 hover:ring-red-200" title="Delete">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-stone-500">No items yet. <a href="{{ route('admin.menu.create') }}" class="text-brand-600 underline">Add your first dish</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $items->links() }}</div>
@endsection
