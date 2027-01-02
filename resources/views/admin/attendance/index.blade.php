@extends('layouts.admin', ['title' => 'Staff Attendance & Shifts'])

@section('content')
{{-- Summary Cards --}}
<div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Total Staff</div>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $summary['total'] }}</div>
                <div class="mt-1 text-xs font-medium text-sky-700">Active team</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>
    </div>
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-brand-600"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Present Today</div>
                <div class="mt-2 text-2xl font-extrabold text-brand-700">{{ $summary['present'] }}</div>
                <div class="mt-1 text-xs font-medium text-brand-700">Checked in</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-saffron-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Half Day</div>
                <div class="mt-2 text-2xl font-extrabold text-amber-600">{{ $summary['half_day'] }}</div>
                <div class="mt-1 text-xs font-medium text-stone-400">Partial shift</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-saffron-50 text-saffron-600 ring-1 ring-saffron-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-red-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Absent</div>
                <div class="mt-2 text-2xl font-extrabold text-red-600">{{ $summary['absent'] }}</div>
                <div class="mt-1 text-xs font-medium text-stone-400">On leave</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-red-50 text-red-600 ring-1 ring-red-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>
</div>

<div class="card mb-4 flex flex-wrap items-center justify-between gap-3 p-4">
    <div class="flex flex-wrap items-center gap-3">
        <form method="GET" class="flex items-center gap-2.5">
            <label class="text-xs font-semibold uppercase tracking-wider text-stone-500">Attendance Date</label>
            <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="input w-auto py-1.5 text-sm">
        </form>
        <form method="POST" action="{{ route('admin.attendance.holiday') }}" class="flex items-center gap-2">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            @if (! $isClosedDay)
                <input type="text" name="label" placeholder="Holiday reason (optional)" class="input w-44 py-1.5 text-xs">
                <button type="submit" class="btn-light btn-sm text-red-600 ring-red-200 hover:bg-red-50">Mark Closed / Holiday</button>
            @else
                <button type="submit" class="btn-sm rounded-xl bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 ring-1 ring-red-200 hover:bg-red-100">
                    Closed: {{ $isClosedDay->label ?: 'Holiday' }} (Click to Reopen)
                </button>
            @endif
        </form>
    </div>
    <div class="text-xs font-medium text-stone-500">
        {{ \Carbon\Carbon::parse($month . '-01')->format('F Y') }} · <span class="font-bold text-stone-800">{{ $daysInMonth }} days</span>
    </div>
</div>

@if ($isClosedDay)
    <div class="mb-4 flex items-center gap-2 rounded-2xl bg-red-50 px-4 py-3 text-xs font-semibold text-red-700 ring-1 ring-red-200">
        <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        Restaurant is marked Closed / Holiday on {{ \Carbon\Carbon::parse($date)->format('d-M-Y') }} ({{ $isClosedDay->label ?: 'Holiday' }}) — Absent / Leave will NOT be deducted from anyone's salary for this date.
    </div>
@endif

<div class="card overflow-visible">
    <table class="table-basic">
        <thead>
            <tr>
                <th>Staff (Click for Report)</th>
                <th>Role</th>
                <th>Shift</th>
                <th>Status</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Month (P / H / A)</th>
                <th>Est. Salary ({{ $daysInMonth }}d)</th>
                <th class="text-right">Save</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($staff as $u)
            @php
                $rec = $todayRecords->get($u->id);
                $sum = $monthlySummary->get($u->id, ['present' => 0, 'half_day' => 0, 'absent' => 0]);
            @endphp
            <tr>
                <td>
                    <a href="{{ route('admin.attendance.show', $u) }}" class="group inline-flex items-center gap-2.5">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-700 group-hover:bg-brand-600 group-hover:text-white transition">
                            {{ strtoupper(substr($u->name, 0, 1)) }}
                        </span>
                        <div>
                            <div class="font-semibold text-stone-900 group-hover:text-brand-700 group-hover:underline">{{ $u->name }}</div>
                            <div class="text-[11px] text-stone-400">View report →</div>
                        </div>
                    </a>
                </td>
                <td><span class="badge bg-stone-100 text-stone-700 capitalize">{{ $u->role }}</span></td>
                <td>
                    <x-select name="shift"
                              form="att-{{ $u->id }}"
                              size="sm"
                              :options="array_combine(\App\Models\StaffAttendance::SHIFTS, \App\Models\StaffAttendance::SHIFTS)"
                              :value="$rec?->shift ?? 'Full Day'"
                              class="w-32" />
                </td>
                <td>
                    <x-select name="status"
                              form="att-{{ $u->id }}"
                              size="sm"
                              :options="\App\Models\StaffAttendance::STATUSES"
                              :value="$rec?->status ?? 'present'"
                              class="w-32" />
                </td>
                <td>
                    <input form="att-{{ $u->id }}" type="hidden" name="check_in_on" value="0">
                    <label class="inline-flex cursor-pointer items-center gap-2">
                        <input form="att-{{ $u->id }}" type="checkbox" name="check_in_on" value="1" @checked((bool) $rec?->check_in)
                               onchange="document.getElementById('att-{{ $u->id }}').submit()"
                               class="peer sr-only">
                        <span class="relative h-5 w-9 rounded-full bg-stone-200 transition peer-checked:bg-brand-600 after:absolute after:left-0.5 after:top-0.5 after:size-4 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-4"></span>
                        <span class="text-[11px] font-semibold {{ $rec?->check_in ? 'text-brand-700' : 'text-stone-400' }}">
                            {{ $rec?->check_in ? \Carbon\Carbon::parse($rec->check_in)->format('h:i A') : 'Off' }}
                        </span>
                    </label>
                </td>
                <td>
                    <input form="att-{{ $u->id }}" type="hidden" name="check_out_on" value="0">
                    <label class="inline-flex cursor-pointer items-center gap-2">
                        <input form="att-{{ $u->id }}" type="checkbox" name="check_out_on" value="1" @checked((bool) $rec?->check_out)
                               onchange="document.getElementById('att-{{ $u->id }}').submit()"
                               class="peer sr-only">
                        <span class="relative h-5 w-9 rounded-full bg-stone-200 transition peer-checked:bg-brand-600 after:absolute after:left-0.5 after:top-0.5 after:size-4 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-4"></span>
                        <span class="text-[11px] font-semibold {{ $rec?->check_out ? 'text-brand-700' : 'text-stone-400' }}">
                            {{ $rec?->check_out ? \Carbon\Carbon::parse($rec->check_out)->format('h:i A') : 'Off' }}
                        </span>
                    </label>
                </td>
                <td class="text-xs font-semibold whitespace-nowrap">
                    <span class="text-brand-700">{{ $sum['present'] }}P</span> ·
                    <span class="text-amber-600">{{ $sum['half_day'] }}H</span> ·
                    <span class="text-red-600">{{ $sum['absent'] }}A</span>
                </td>
                <td class="whitespace-nowrap">
                    @php
                        $rate = (float) ($u->daily_salary ?? 0);
                        $payDays = max(0, $daysInMonth - $sum['absent'] - ($sum['half_day'] * 0.5));
                        $payAmt = round($payDays * $rate, 2);
                    @endphp
                    <a href="{{ route('admin.attendance.show', $u) }}" class="text-xs font-bold {{ $rate > 0 ? 'text-brand-700 hover:underline' : 'text-stone-400 hover:text-brand-700' }}">
                        {{ $rate > 0 ? \App\Models\Setting::money($payAmt) : 'Set rate →' }}
                    </a>
                    @if ($rate > 0)
                        <div class="text-[10px] text-stone-400">{{ \App\Models\Setting::money($rate) }}/day · {{ $payDays }}d</div>
                    @endif
                </td>
                <td class="text-right">
                    <form id="att-{{ $u->id }}" method="POST" action="{{ route('admin.attendance.store') }}">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $u->id }}">
                        <input type="hidden" name="work_date" value="{{ $date }}">
                        <button type="submit" class="btn-primary btn-sm">Save</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="9" class="py-10 text-center text-stone-500">No staff accounts found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
