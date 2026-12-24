@extends('layouts.admin', ['title' => 'Staff'])

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.staff.store') }}" class="card h-fit space-y-4 p-5">
        @csrf
        <h3 class="font-bold text-stone-900">Add staff member</h3>
        <div><label class="label">Name</label><input name="name" value="{{ old('name') }}" required class="input"></div>
        <div><label class="label">Email (login)</label><input name="email" type="email" value="{{ old('email') }}" required class="input"></div>
        <div><label class="label">Phone</label><input name="phone" value="{{ old('phone') }}" class="input"></div>
        <div>
            <label class="label">Role</label>
            <x-select name="role" :options="\App\Models\User::ROLES" :value="old('role', 'waiter')" placeholder="" />
        </div>
        <div><label class="label">Password</label><input name="password" type="password" required minlength="6" class="input"></div>
        <button class="btn-primary w-full">Add</button>
        <p class="text-xs text-stone-500"><b>Owner</b>: everything · <b>Kitchen</b>: Kitchen Display · <b>Waiter</b>: table requests, serving &amp; payments.</p>
    </form>

    <div class="space-y-3 lg:col-span-2">
        @foreach ($staff as $u)
            <div class="card p-4" x-data="{ edit: false }">
                <div class="flex items-center gap-4">
                    <div class="grid size-11 place-items-center rounded-full bg-brand-100 font-bold text-brand-700">{{ strtoupper(substr($u->name, 0, 1)) }}</div>
                    <div class="flex-1 min-w-0">
                        <div class="font-semibold text-stone-900">{{ $u->name }} @if($u->is(auth()->user()))<span class="text-xs text-stone-400">(you)</span>@endif</div>
                        <div class="truncate text-sm text-stone-500">{{ $u->email }} {{ $u->phone ? '· '.$u->phone : '' }}</div>
                    </div>
                    <span class="badge {{ ['owner' => 'bg-brand-50 text-brand-700', 'kitchen' => 'bg-saffron-50 text-saffron-600', 'waiter' => 'bg-sky-50 text-sky-700'][$u->role] ?? '' }}">{{ \App\Models\User::ROLES[$u->role] ?? $u->role }}</span>
                    @unless ($u->is_active)<span class="badge bg-red-50 text-red-600">Disabled</span>@endunless
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="edit = !edit"
                                class="inline-flex size-8 items-center justify-center rounded-lg text-stone-600 ring-1 ring-stone-200 transition hover:bg-brand-50 hover:text-brand-700 hover:ring-brand-200"
                                title="Edit">
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </button>
                        @unless ($u->is(auth()->user()))
                            <button type="button"
                                    @click="confirmForm(document.getElementById('del-u-{{ $u->id }}'), { title: 'Remove staff member?', text: @js($u->name) + ' will no longer be able to log in.', confirmText: 'Remove', danger: true })"
                                    class="inline-flex size-8 items-center justify-center rounded-lg text-red-600 ring-1 ring-red-100 transition hover:bg-red-50 hover:ring-red-200"
                                    title="Delete">
                                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        @endunless
                    </div>
                </div>
                <form x-show="edit" x-cloak method="POST" action="{{ route('admin.staff.update', $u) }}" class="mt-4 grid gap-3 border-t border-stone-100 pt-4 sm:grid-cols-2">
                    @csrf @method('PUT')
                    <input name="name" value="{{ $u->name }}" required class="input">
                    <input name="email" type="email" value="{{ $u->email }}" required class="input">
                    <input name="phone" value="{{ $u->phone }}" placeholder="Phone" class="input">
                    <x-select name="role" :options="\App\Models\User::ROLES" :value="$u->role" placeholder="" :disabled="$u->is(auth()->user())" />
                    @if ($u->is(auth()->user()))<input type="hidden" name="role" value="owner">@endif
                    <input name="password" type="password" minlength="6" placeholder="New password (leave empty to keep)" class="input">
                    <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($u->is_active) class="size-4 rounded text-brand-600"> Active (can log in)</label>
                    <div class="flex gap-2 sm:col-span-2">
                        <button class="btn-primary btn-sm">Save changes</button>
                    </div>
                </form>
                <form id="del-u-{{ $u->id }}" method="POST" action="{{ route('admin.staff.destroy', $u) }}">@csrf @method('DELETE')</form>
            </div>
        @endforeach
    </div>
</div>
@endsection
