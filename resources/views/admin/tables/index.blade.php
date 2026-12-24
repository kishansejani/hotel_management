@extends('layouts.admin', ['title' => 'Tables & QR codes'])

@section('actions')
    <a href="{{ route('admin.tables.print') }}" target="_blank" class="btn-primary btn-sm">
        <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        Print all QR codes
    </a>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.tables.store') }}" class="card mb-6 flex flex-wrap items-end gap-3 p-5">
    @csrf
    <div><label class="label">Table no. (URL code)</label><input name="code" required placeholder="11" class="input w-36" pattern="[A-Za-z0-9_\-]+"></div>
    <div><label class="label">Display name</label><input name="name" placeholder="Table 11 (auto)" class="input w-48"></div>
    <div><label class="label">Seats</label><input name="seats" type="number" min="1" value="4" class="input w-24"></div>
    <input type="hidden" name="is_active" value="1">
    <button class="btn-primary">+ Add table</button>
</form>

@php
    $qrBase = \Illuminate\Support\Str::before($tables->first()?->url ?? url('/'), '/t/');
    $localOnly = \Illuminate\Support\Str::contains($qrBase, ['.test', 'localhost', '127.0.0.1']);
@endphp
<div class="mb-6 rounded-2xl p-4 text-sm ring-1 {{ $localOnly ? 'bg-amber-50 text-amber-900 ring-amber-200' : 'bg-brand-50 text-brand-900 ring-brand-100' }}">
    <b>QR codes open:</b> <code>{{ $qrBase }}/t/…</code>
    @if ($localOnly)
        <div class="mt-1 flex items-start gap-2">
            <svg class="mt-0.5 size-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <span>This address only works on this computer. A phone that scans it shows "copy text".
            To use phones, run <code class="font-semibold">php artisan share</code> in the terminal (temporary public link), or set your live domain in
            <a href="{{ route('admin.settings') }}" class="font-semibold underline">Settings → QR code address</a>.</span>
        </div>
    @else
        <div class="mt-1">Phones can scan these codes. If the link stops working, run <code class="font-semibold">php artisan share</code> again and re-scan, or update
            <a href="{{ route('admin.settings') }}" class="font-semibold underline">Settings → QR code address</a>.</div>
    @endif
</div>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @foreach ($tables as $t)
        <div class="card p-5 {{ $t->is_active ? '' : 'opacity-60' }}"
             x-data="{
                edit: false,
                seats: {{ $t->seats }},
                savingSeats: false,
                async setSeats(next) {
                    if (next < 1 || next > 50 || this.savingSeats) return;
                    const prev = this.seats;
                    this.seats = next;
                    this.savingSeats = true;
                    try {
                        await api(@js(route('admin.tables.seats', $t)), 'POST', { seats: next });
                        $store.toast.show(@js($t->name) + ': ' + next + ' seats');
                    } catch (e) {
                        this.seats = prev;
                        $store.toast.show(e.message, 'error');
                    } finally {
                        this.savingSeats = false;
                    }
                }
             }">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-lg font-bold text-stone-900">{{ $t->name }}</div>
                    <div class="text-xs text-stone-500">/t/{{ $t->code }}</div>
                </div>
                @if ($t->open_orders_count)
                    <span class="badge bg-saffron-50 text-saffron-600">Occupied</span>
                @else
                    <span class="badge bg-stone-100 text-stone-500">Free</span>
                @endif
            </div>

            {{-- Quick inline seat manager --}}
            <div class="mt-3 flex items-center justify-between rounded-xl bg-stone-50 px-3 py-2 ring-1 ring-stone-200/70">
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-600">
                    <svg class="size-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M8 10v8M16 10v8M6 18h4M14 18h4"/></svg>
                    Seats
                </span>
                <div class="inline-flex items-center gap-1.5">
                    <button type="button" @click="setSeats(seats - 1)" :disabled="seats <= 1 || savingSeats"
                            class="grid size-6 place-items-center rounded-md bg-white text-sm font-bold text-stone-700 ring-1 ring-stone-200 transition hover:bg-stone-100 disabled:opacity-40"
                            title="Decrease seats">−</button>
                    <span class="min-w-6 text-center text-sm font-bold text-stone-900" x-text="seats"></span>
                    <button type="button" @click="setSeats(seats + 1)" :disabled="seats >= 50 || savingSeats"
                            class="grid size-6 place-items-center rounded-md bg-white text-sm font-bold text-stone-700 ring-1 ring-stone-200 transition hover:bg-stone-100 disabled:opacity-40"
                            title="Increase seats">+</button>
                </div>
            </div>
            <img src="{{ route('admin.tables.qr', $t) }}" alt="QR {{ $t->name }}" class="mx-auto my-4 size-36">
            <div class="flex flex-wrap items-center justify-center gap-1.5">
                <a href="{{ route('admin.tables.qr', $t) }}?size=800" download="qr-table-{{ $t->code }}.svg" class="btn-light btn-sm" title="Download QR">
                    <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    QR
                </a>
                <a href="{{ $t->url }}" target="_blank" class="btn-light btn-sm" title="Open customer menu">Open ↗</a>
                <a href="{{ route('admin.tables.show', $t) }}" class="btn-light btn-sm">Orders</a>
                <button type="button" @click="edit = !edit"
                        class="inline-flex size-8 items-center justify-center rounded-lg text-stone-600 ring-1 ring-stone-200 transition hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-200"
                        title="Edit table">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </button>
                <button type="button"
                        @click="confirmForm(document.getElementById('del-t-{{ $t->id }}'), { title: 'Delete table?', text: @js($t->name) + ' will be removed.', confirmText: 'Delete', danger: true })"
                        class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 ring-1 ring-red-100 transition hover:bg-red-50 hover:ring-red-200"
                        title="Delete table">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </div>
            <form x-show="edit" x-cloak method="POST" action="{{ route('admin.tables.update', $t) }}" class="mt-4 space-y-2 border-t border-stone-100 pt-4">
                @csrf @method('PUT')
                <input name="code" value="{{ $t->code }}" class="input py-1.5" required>
                <input name="name" value="{{ $t->name }}" class="input py-1.5">
                <input name="seats" type="number" value="{{ $t->seats }}" class="input py-1.5">
                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($t->is_active) class="size-4 rounded text-brand-600"> Active</label>
                <p class="text-xs text-amber-700">Changing the code changes the QR – reprint it.</p>
                <button class="btn-primary btn-sm w-full">Save changes</button>
            </form>
            <form id="del-t-{{ $t->id }}" method="POST" action="{{ route('admin.tables.destroy', $t) }}">@csrf @method('DELETE')</form>
        </div>
    @endforeach
</div>
@endsection
