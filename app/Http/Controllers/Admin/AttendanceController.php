<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SlotOverride;
use App\Models\StaffAttendance;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->input('date', now()->toDateString());
        $month = substr($date, 0, 7);
        $daysInMonth = Carbon::parse($month . '-01')->daysInMonth;

        $staff = User::orderBy('name')->get();
        $todayRecords = StaffAttendance::whereDate('work_date', $date)
            ->get()
            ->keyBy('user_id');

        $closedDates = SlotOverride::where('is_closed', true)
            ->where('override_date', 'like', $month . '%')
            ->pluck('override_date')
            ->map->toDateString()
            ->all();

        $isClosedDay = SlotOverride::whereDate('override_date', $date)
            ->where('is_closed', true)
            ->first();

        $monthlySummary = StaffAttendance::where('work_date', 'like', $month . '%')
            ->get()
            ->groupBy('user_id')
            ->map(function ($rows) use ($closedDates) {
                $nonClosed = $rows->reject(fn ($r) => in_array($r->work_date->toDateString(), $closedDates, true));

                return [
                    'present' => $rows->where('status', 'present')->count(),
                    'half_day' => $nonClosed->where('status', 'half_day')->count(),
                    'absent' => $nonClosed->where('status', 'absent')->count(),
                ];
            });

        $summary = [
            'total' => $staff->count(),
            'present' => $todayRecords->where('status', 'present')->count(),
            'half_day' => $isClosedDay ? 0 : $todayRecords->where('status', 'half_day')->count(),
            'absent' => $isClosedDay ? 0 : $todayRecords->where('status', 'absent')->count(),
        ];

        return view('admin.attendance.index', compact('staff', 'date', 'month', 'daysInMonth', 'closedDates', 'isClosedDay', 'todayRecords', 'monthlySummary', 'summary'));
    }

    public function toggleHoliday(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'label' => ['nullable', 'string', 'max:80'],
        ]);

        $date = Carbon::parse($data['date'])->toDateString();
        $existing = SlotOverride::whereDate('override_date', $date)->first();

        if ($existing && $existing->is_closed) {
            $existing->update(['is_closed' => false, 'label' => null]);

            return back()->with('ok', "Removed closed/holiday status for {$date}.");
        }

        SlotOverride::updateOrCreate(
            ['override_date' => $date],
            ['is_closed' => true, 'label' => ($data['label'] ?? null) ?: 'Holiday / Closed']
        );

        return back()->with('ok', "{$date} marked as Closed / Holiday (no salary deduction).");
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'work_date' => ['required', 'date'],
            'shift' => ['required', 'in:' . implode(',', StaffAttendance::SHIFTS)],
            'status' => ['required', 'in:' . implode(',', array_keys(StaffAttendance::STATUSES))],
            'check_in_on' => ['nullable', 'boolean'],
            'check_out_on' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $existing = StaffAttendance::where('user_id', $data['user_id'])
            ->whereDate('work_date', $data['work_date'])
            ->first();

        $checkIn = $request->boolean('check_in_on')
            ? ($existing?->check_in ?: now()->format('H:i:s'))
            : null;
        $checkOut = $request->boolean('check_out_on')
            ? ($existing?->check_out ?: now()->format('H:i:s'))
            : null;

        StaffAttendance::updateOrCreate(
            ['user_id' => $data['user_id'], 'work_date' => $data['work_date']],
            [
                'shift' => $data['shift'],
                'status' => $data['status'],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'notes' => ($data['notes'] ?? null) ?: null,
            ]
        );

        return back()->with('ok', 'Attendance saved.');
    }

    public function updateSalary(Request $request, User $user)
    {
        $data = $request->validate([
            'daily_salary' => ['required', 'numeric', 'min:0', 'max:999999'],
        ]);

        $user->update(['daily_salary' => round((float) $data['daily_salary'], 2)]);

        return back()->with('ok', "Daily salary updated for {$user->name}.");
    }

    public function show(Request $request, User $user)
    {
        $data = $this->buildUserReport($request, $user);

        return view('admin.attendance.show', $data);
    }

    public function exportPdf(Request $request, User $user)
    {
        $data = $this->buildUserReport($request, $user);

        $pdf = Pdf::loadView('admin.attendance.pdf', $data + [
            'restaurantName' => Setting::get('restaurant_name'),
        ])->setPaper('a4', 'portrait');

        $filename = 'Attendance-' . str($user->name)->slug() . '-' . $data['from']->format('Ymd') . '-' . $data['to']->format('Ymd') . '.pdf';

        return $pdf->download($filename);
    }

    public function exportExcel(Request $request, User $user)
    {
        $data = $this->buildUserReport($request, $user);
        $filename = 'Attendance-' . str($user->name)->slug() . '-' . $data['from']->format('Ymd') . '-' . $data['to']->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($data, $user) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, ['Spice Garden - Staff Attendance Report', $user->name . ' (' . ucfirst($user->role) . ')']);
            fputcsv($out, ['Period', $data['periodLabel']]);
            fputcsv($out, []);
            fputcsv($out, ['Summary', 'Total Days: ' . $data['counts']['total'], 'Present: ' . $data['counts']['present'], 'Half Day: ' . $data['counts']['half_day'], 'Absent: ' . $data['counts']['absent']]);
            fputcsv($out, ['Salary', 'Daily Rate: Rs ' . number_format($data['dailySalary'], 2, '.', ''), 'Payable Days: ' . $data['payableDays'], 'Payable Salary: Rs ' . number_format($data['payableSalary'], 2, '.', '')]);
            fputcsv($out, []);
            fputcsv($out, ['Date', 'Day', 'Shift', 'Status', 'Check In', 'Check Out', 'Notes']);

            foreach ($data['records'] as $r) {
                fputcsv($out, [
                    $r->work_date->format('d-M-Y'),
                    $r->work_date->format('l'),
                    $r->shift,
                    StaffAttendance::STATUSES[$r->status] ?? $r->status,
                    $r->check_in ?: '-',
                    $r->check_out ?: '-',
                    $r->notes ?: '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function buildUserReport(Request $request, User $user): array
    {
        $hasCustom = $request->filled('from') || $request->filled('to');
        $range = $request->input('range', 'month');

        if ($hasCustom) {
            $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : Carbon::parse($request->to)->startOfDay();
            $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : $from->copy()->endOfDay();
            if ($from->gt($to)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }
            $periodLabel = $from->isSameDay($to) ? $from->format('d-M-Y') : $from->format('d-M-Y') . ' – ' . $to->format('d-M-Y');
        } else {
            [$from, $to, $periodLabel] = match ($range) {
                'week' => [now()->startOfWeek()->startOfDay(), now()->endOfDay(), 'This Week'],
                'last_month' => [now()->subMonth()->startOfMonth(), now()->subMonth()->endOfMonth(), now()->subMonth()->format('F Y')],
                '3months' => [now()->subMonths(2)->startOfMonth(), now()->endOfDay(), 'Last 3 Months'],
                default => [now()->startOfMonth(), now()->endOfDay(), now()->format('F Y')],
            };
        }

        $records = StaffAttendance::where('user_id', $user->id)
            ->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])
            ->orderByDesc('work_date')
            ->get();

        $closedDates = SlotOverride::where('is_closed', true)
            ->whereBetween('override_date', [$from->toDateString(), $to->toDateString()])
            ->pluck('override_date')
            ->map->toDateString()
            ->all();

        $totalMonthDays = $hasCustom
            ? max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1)
            : $from->daysInMonth;

        $deductAbsent = $records->filter(fn ($r) => $r->status === 'absent' && ! in_array($r->work_date->toDateString(), $closedDates, true))->count();
        $deductHalf = $records->filter(fn ($r) => $r->status === 'half_day' && ! in_array($r->work_date->toDateString(), $closedDates, true))->count();

        $counts = [
            'total' => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'half_day' => $deductHalf,
            'absent' => $deductAbsent,
        ];

        $dailySalary = (float) ($user->daily_salary ?? 0);
        $payableDays = max(0, $totalMonthDays - $deductAbsent - ($deductHalf * 0.5));
        $payableSalary = round($payableDays * $dailySalary, 2);

        return compact('user', 'records', 'counts', 'from', 'to', 'range', 'hasCustom', 'periodLabel', 'dailySalary', 'payableDays', 'payableSalary', 'totalMonthDays', 'closedDates');
    }
}
