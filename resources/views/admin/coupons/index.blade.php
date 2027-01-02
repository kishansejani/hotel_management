@extends('layouts.admin', ['title' => 'Coupons & Offers'])

@section('content')
<div class="grid gap-6 lg:grid-cols-3" x-data="{ editing: null }">
    <form method="POST" action="{{ route('admin.coupons.store') }}" class="card h-fit space-y-4 p-5">
        @csrf
        <h3 class="font-bold text-stone-900">Create coupon</h3>
        <div>
            <label class="label">Promo code</label>
            <input name="code" required class="input uppercase" placeholder="e.g. WELCOME10">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="label">Discount type</label>
                <x-select name="type" :options="['percent' => 'Percentage (%)', 'fixed' => 'Flat (Rs)']" value="percent" />
            </div>
            <div>
                <label class="label">Value</label>
                <input name="value" type="number" step="0.01" min="0.01" required class="input" placeholder="10">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="label">Min order (Rs)</label>
                <input name="min_order" type="number" step="0.01" min="0" value="0" class="input">
            </div>
            <div>
                <label class="label">Max discount (Rs)</label>
                <input name="max_discount" type="number" step="0.01" min="0" class="input" placeholder="Optional">
            </div>
        </div>
        <div>
            <label class="label">Valid until</label>
            <input name="expires_at" type="date" class="input">
        </div>
        <input type="hidden" name="is_active" value="1">
        <button class="btn-primary w-full">Create coupon</button>
    </form>

    <div class="lg:col-span-2"
         x-data="smartTable('coupons', [
            { key: 'code', label: 'Code' },
            { key: 'discount', label: 'Discount' },
            { key: 'min', label: 'Min Order' },
            { key: 'expiry', label: 'Expires' },
            { key: 'active', label: 'Active' },
         ])">
        <div class="mb-3 flex items-center justify-between">
            <div class="text-xs font-medium text-stone-500">Click column headers to sort</div>
            <x-table-columns />
        </div>

        <div class="card overflow-x-auto">
            <table class="table-basic">
                <thead>
                    <tr>
                        <x-th-sort col="code" :index="0" label="Code" />
                        <x-th-sort col="discount" :index="1" label="Discount" />
                        <x-th-sort col="min" :index="2" label="Min Order" />
                        <x-th-sort col="expiry" :index="3" label="Expires" />
                        <x-th-sort col="active" :index="4" label="Active" class="w-20" />
                        <th class="w-24 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody x-ref="tbody">
                @forelse ($coupons as $c)
                    <tr data-row>
                        <td x-show="isVisible('code')" data-sort="{{ $c->code }}">
                            <span class="inline-flex items-center rounded-lg bg-brand-50 px-2.5 py-1 font-mono text-xs font-bold text-brand-800 ring-1 ring-brand-200">{{ $c->code }}</span>
                        </td>
                        <td x-show="isVisible('discount')" data-sort="{{ $c->value }}" class="font-semibold text-stone-900">
                            {{ $c->type === 'percent' ? rtrim(rtrim((string) $c->value, '0'), '.') . '%' : 'Rs ' . number_format($c->value, 2) }}
                            @if ($c->max_discount)
                                <span class="block text-[11px] font-normal text-stone-400">Up to Rs {{ number_format($c->max_discount, 0) }}</span>
                            @endif
                        </td>
                        <td x-show="isVisible('min')" data-sort="{{ $c->min_order }}">
                            Rs {{ number_format($c->min_order, 0) }}
                        </td>
                        <td x-show="isVisible('expiry')" data-sort="{{ $c->expires_at?->format('Y-m-d') ?? '9999-12-31' }}" class="text-xs text-stone-500">
                            {{ $c->expires_at?->format('d-M-Y') ?? 'No expiry' }}
                        </td>
                        <td x-show="isVisible('active')" data-sort="{{ $c->is_active ? 1 : 0 }}">
                            <form method="POST" action="{{ route('admin.coupons.update', $c) }}" class="inline">
                                @csrf @method('PUT')
                                <input type="hidden" name="code" value="{{ $c->code }}">
                                <input type="hidden" name="type" value="{{ $c->type }}">
                                <input type="hidden" name="value" value="{{ $c->value }}">
                                <input type="hidden" name="min_order" value="{{ $c->min_order }}">
                                <input type="hidden" name="max_discount" value="{{ $c->max_discount }}">
                                <input type="hidden" name="expires_at" value="{{ $c->expires_at?->format('Y-m-d') }}">
                                <input type="hidden" name="is_active" value="{{ $c->is_active ? 0 : 1 }}">
                                <button type="submit" class="badge cursor-pointer transition {{ $c->is_active ? 'bg-brand-50 text-brand-700 ring-1 ring-brand-200 hover:bg-brand-100' : 'bg-red-50 text-red-600 ring-1 ring-red-200 hover:bg-red-100' }}">
                                    {{ $c->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td class="text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <button type="button"
                                        @click="editing = { id: {{ $c->id }}, code: @js($c->code), type: @js($c->type), value: {{ (float) $c->value }}, min_order: {{ (float) $c->min_order }}, max_discount: @js($c->max_discount !== null ? (float) $c->max_discount : ''), expires_at: @js($c->expires_at?->format('Y-m-d') ?? ''), is_active: @js($c->is_active ? '1' : '0') }"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-stone-600 ring-1 ring-stone-200 transition hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-200"
                                        title="Edit">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button type="button"
                                        @click="confirmForm(document.getElementById('del-c-{{ $c->id }}'), { title: 'Delete coupon?', text: @js($c->code) + ' will be removed.', confirmText: 'Delete', danger: true })"
                                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 ring-1 ring-red-100 transition hover:bg-red-50 hover:ring-red-200"
                                        title="Delete">
                                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                            <form id="del-c-{{ $c->id }}" method="POST" action="{{ route('admin.coupons.destroy', $c) }}" class="hidden">@csrf @method('DELETE')</form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-stone-500">No coupons created yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Edit Coupon Modal --}}
    <div x-show="editing" x-cloak @keydown.escape.window="editing = null" @click.self="editing = null"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-xs">
        <template x-if="editing">
            <form method="POST" :action="@js(url('admin/coupons')) + '/' + editing.id" class="card w-full max-w-md space-y-4 bg-white p-6 shadow-2xl">
                @csrf @method('PUT')
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-stone-900">Edit coupon</h3>
                    <button type="button" @click="editing = null" class="rounded-lg p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-700">✕</button>
                </div>
                <div>
                    <label class="label">Promo code</label>
                    <input name="code" x-model="editing.code" required class="input uppercase">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Discount type</label>
                        <select name="type" x-model="editing.type" class="input">
                            <option value="percent">Percentage (%)</option>
                            <option value="fixed">Flat (Rs)</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Value</label>
                        <input name="value" type="number" step="0.01" min="0.01" x-model="editing.value" required class="input">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Min order (Rs)</label>
                        <input name="min_order" type="number" step="0.01" min="0" x-model="editing.min_order" class="input">
                    </div>
                    <div>
                        <label class="label">Max discount (Rs)</label>
                        <input name="max_discount" type="number" step="0.01" min="0" x-model="editing.max_discount" class="input" placeholder="Optional">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Valid until</label>
                        <input name="expires_at" type="date" x-model="editing.expires_at" class="input">
                    </div>
                    <div>
                        <label class="label">Status</label>
                        <select name="is_active" x-model="editing.is_active" class="input">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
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
