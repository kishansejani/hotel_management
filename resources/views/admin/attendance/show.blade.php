@extends('layouts.admin', ['title' => $user->name . ' · Attendance Report'])

@section('back')
    <a href="{{ route('admin.attendance.index') }}" class="btn-light btn-sm">← Back to Attendance</a>
@endsection

@section('content')
{{-- Filters & Export --}}
<div class="card mb-6 p-4">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="flex flex-wrap items-end gap-3">
            <form method="GET" action="{{ route('admin.attendance.show', $user) }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="label">Quick Range</label>
                    <x-select name="range"
                              :options="[
                                  'week' => 'This Week',
                                  'month' => 'This Month',
                                  'last_month' => 'Last Month',
                                  '3months' => 'Last 3 Months',
                              ]"
                              :value="$hasCustom ? '' : $range"
                              placeholder="Custom Date Range"
                              :auto-submit="true"
                              class="w-48" />
                </div>
            </form>

            <form method="GET" action="{{ route('admin.attendance.show', $user) }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="label">From Date</label>
                    <input type="date" name="from" value="{{ $hasCustom ? $from->toDateString() : '' }}" class="input w-40">
                </div>
                <div>
                    <label class="label">To Date</label>
                    <input type="date" name="to" value="{{ $hasCustom ? $to->toDateString() : '' }}" class="input w-40">
                </div>
                <button type="submit" class="btn-primary">Filter</button>
                @if ($hasCustom)
                    <a href="{{ route('admin.attendance.show', $user) }}" class="btn-light">Reset</a>
                @endif
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.attendance.pdf', [$user] + request()->query()) }}"
               class="btn-light btn-sm inline-flex items-center gap-1.5 py-2.5">
                <svg class="size-4 text-red-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export PDF
            </a>
            <a href="{{ route('admin.attendance.excel', [$user] + request()->query()) }}"
               class="btn-primary btn-sm inline-flex items-center gap-1.5 py-2.5">
                <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Export Excel
            </a>
        </div>
    </div>
</div>

{{-- Salary Calculation Card --}}
<div class="card mb-6 flex flex-wrap items-center justify-between gap-4 bg-brand-50/50 p-5 ring-1 ring-brand-200">
    <div>
        <div class="text-xs font-bold uppercase tracking-wider text-brand-700">Automatic Salary Calculation ({{ $totalMonthDays }}-Day Period)</div>
        <div class="mt-1 text-2xl font-extrabold text-brand-900">{{ \App\Models\Setting::money($payableSalary) }}</div>
        <div class="mt-1 text-xs text-stone-600">
            Daily Rate: <b>{{ \App\Models\Setting::money($dailySalary) }}</b> ·
            Payable Days: <b>{{ $payableDays }} / {{ $totalMonthDays }}</b>
            ({{ $counts['absent'] }} absent{{ $counts['half_day'] ? ', ' . $counts['half_day'] . ' half day' : '' }})
            @if (count($closedDates) > 0)
                · <span class="font-semibold text-brand-700">{{ count($closedDates) }} holiday/closed day(s) paid</span>
            @endif
        </div>
    </div>
    <form method="POST" action="{{ route('admin.attendance.salary', $user) }}" class="flex items-end gap-2">
        @csrf
        <div>
            <label class="label">Per-Day Salary (Rs)</label>
            <input type="number" name="daily_salary" step="0.01" min="0" value="{{ $dailySalary ?: '' }}" placeholder="e.g. 500" required class="input w-36 bg-white">
        </div>
        <button type="submit" class="btn-primary">Save Rate</button>
    </form>
</div>

{{-- Staff Summary Cards --}}
<div class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-sky-500"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Logged Days · {{ $periodLabel }}</div>
                <div class="mt-2 text-2xl font-extrabold text-stone-900">{{ $counts['total'] }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </span>
        </div>
    </div>
    <div class="card relative overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="absolute inset-x-0 top-0 h-1 bg-brand-600"></div>
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Present</div>
                <div class="mt-2 text-2xl font-extrabold text-brand-700">{{ $counts['present'] }}</div>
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
                <div class="mt-2 text-2xl font-extrabold text-amber-600">{{ $counts['half_day'] }}</div>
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
                <div class="mt-2 text-2xl font-extrabold text-red-600">{{ $counts['absent'] }}</div>
            </div>
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-red-50 text-red-600 ring-1 ring-red-100">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
    </div>
</div>

{{-- Attendance Records --}}
<div class="card overflow-x-auto">
    <table class="table-basic">
        <thead>
            <tr>
                <th>Date</th>
                <th>Day</th>
                <th>Shift</th>
                <th>Status</th>
                <th>Check In</th>
                <th>Check Out</th>
                <th>Notes</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($records as $r)
            <tr>
                <td class="font-semibold text-stone-900 whitespace-nowrap">{{ $r->work_date->format('d-M-Y') }}</td>
                <td class="text-xs text-stone-500">{{ $r->work_date->format('l') }}</td>
                <td><span class="badge bg-stone-100 text-stone-700">{{ $r->shift }}</span></td>
                <td>
                    @php
                        $isHoliday = in_array($r->work_date->toDateString(), $closedDates, true);
                        $badge = $isHoliday
                            ? 'bg-sky-50 text-sky-700'
                            : match($r->status) {
                                'present' => 'bg-brand-50 text-brand-700',
                                'half_day' => 'bg-saffron-50 text-saffron-700',
                                default => 'bg-red-50 text-red-700',
                            };
                    @endphp
                    <span class="badge {{ $badge }}">{{ $isHoliday ? 'Closed / Holiday (Paid)' : (\App\Models\StaffAttendance::STATUSES[$r->status] ?? $r->status) }}</span>
                </td>
                <td class="text-xs font-medium text-stone-700">{{ $r->check_in ?: '—' }}</td>
                <td class="text-xs font-medium text-stone-700">{{ $r->check_out ?: '—' }}</td>
                <td class="text-xs text-stone-500">{{ $r->notes ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-10 text-center text-stone-500">No attendance records found for {{ $periodLabel }}.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
