@extends('layouts.admin', ['title' => 'Categories'])

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.categories.store') }}" class="card h-fit space-y-4 p-5">
        @csrf
        <h3 class="font-bold text-stone-900">Add category</h3>
        <div><label class="label">Name</label><input name="name" required class="input" placeholder="e.g. Soups"></div>
        <div><label class="label">Sort order</label><input name="sort_order" type="number" min="0" value="{{ $categories->count() }}" class="input"></div>
        <input type="hidden" name="is_active" value="1">
        <button class="btn-primary w-full">Add</button>
    </form>

    <div class="lg:col-span-2"
         x-data="{
            q: '',
            ...smartTable('categories', [
                { key: 'name', label: 'Name' },
                { key: 'order', label: 'Order' },
                { key: 'items', label: 'Items' },
                { key: 'visible', label: 'Visible' },
            ])
         }">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <input type="search" x-model="q" placeholder="Search categories…" class="input w-56 py-1.5 text-xs">
            <x-table-columns />
        </div>

        <div class="card overflow-x-auto">
            <table class="table-basic">
                <thead>
                    <tr>
                        <x-th-sort col="name" :index="0" label="Name" />
                        <x-th-sort col="order" :index="1" label="Order" class="w-24" />
                        <x-th-sort col="items" :index="2" label="Items" class="w-20" />
                        <x-th-sort col="visible" :index="3" label="Visible" class="w-24" />
                        <th class="w-28 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody x-ref="tbody">
                @forelse ($categories as $c)
                    <tr data-row x-data="{ edit: false }" x-show="!q.trim() || @js(strtolower($c->name)).includes(q.trim().toLowerCase())">
                        <td x-show="isVisible('name')" data-sort="{{ $c->name }}">
                            <input form="upd-{{ $c->id }}" name="name" value="{{ $c->name }}"
                                   class="input py-1.5"
                                   :readonly="!edit"
                                   :class="!edit && 'ring-0 bg-transparent px-0 font-semibold text-stone-900'">
                        </td>
                        <td x-show="isVisible('order')" data-sort="{{ $c->sort_order }}">
                            <input form="upd-{{ $c->id }}" name="sort_order" type="number" min="0" value="{{ $c->sort_order }}"
                                   class="input w-20 py-1.5"
                                   :readonly="!edit"
                                   :class="!edit && 'ring-0 bg-transparent px-0 text-stone-700'">
                        </td>
                        <td x-show="isVisible('items')" data-sort="{{ $c->menu_items_count }}">
                            <a href="{{ route('admin.menu.index', ['category' => $c->id]) }}" class="font-semibold text-brand-700 hover:underline">{{ $c->menu_items_count }}</a>
                        </td>
                        <td x-show="isVisible('visible')" data-sort="{{ $c->is_active ? 1 : 0 }}">
                            <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="inline">
                                @csrf @method('PUT')
                                <input type="hidden" name="name" value="{{ $c->name }}">
                                <input type="hidden" name="sort_order" value="{{ $c->sort_order }}">
                                <input type="hidden" name="is_active" value="{{ $c->is_active ? 0 : 1 }}">
                                <button type="submit" class="badge cursor-pointer transition {{ $c->is_active ? 'bg-brand-50 text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100' : 'bg-red-50 text-red-600 ring-1 ring-red-200 hover:bg-red-100' }}">
                                    {{ $c->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button" x-show="!edit" @click="edit = true"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-stone-600 ring-1 ring-stone-200 transition hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-200"
                                        title="Edit">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button type="submit" form="upd-{{ $c->id }}" x-show="edit" x-cloak
                                        class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-600 text-white transition hover:bg-brand-700"
                                        title="Save">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </button>
                                <button type="button"
                                        @click="confirmForm(document.getElementById('del-{{ $c->id }}'), { title: 'Delete category?', text: @js($c->name) + ' will be removed.', confirmText: 'Delete', danger: true })"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 ring-1 ring-red-100 transition hover:bg-red-50 hover:ring-red-200"
                                        title="Delete">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-stone-500">No categories yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @foreach ($categories as $c)
            <form id="upd-{{ $c->id }}" method="POST" action="{{ route('admin.categories.update', $c) }}" class="hidden">@csrf @method('PUT')</form>
            <form id="del-{{ $c->id }}" method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="hidden">@csrf @method('DELETE')</form>
        @endforeach
    </div>
</div>
@endsection
