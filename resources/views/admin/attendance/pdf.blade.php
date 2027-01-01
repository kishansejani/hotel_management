<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; color: #1c1917; font-size: 12px; }
    .hdr { border-bottom: 2px solid #1f6f43; padding-bottom: 10px; margin-bottom: 16px; }
    .title { font-size: 20px; font-weight: bold; color: #1f6f43; }
    .sub { font-size: 11px; color: #57534e; margin-top: 4px; }
    .summary { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
    .summary td { border: 1px solid #e7e5e4; padding: 8px 10px; text-align: center; }
    .summary .num { font-size: 16px; font-weight: bold; color: #1f6f43; }
    table.list { width: 100%; border-collapse: collapse; }
    table.list th { background: #f5f5f4; text-align: left; padding: 8px; border-bottom: 1px solid #d6d3d1; font-size: 11px; text-transform: uppercase; }
    table.list td { padding: 7px 8px; border-bottom: 1px solid #e7e5e4; }
</style>
</head>
<body>
    <div class="hdr">
        <div class="title">{{ $restaurantName }} — Staff Attendance Report</div>
        <div class="sub">Staff: <strong>{{ $user->name }}</strong> ({{ ucfirst($user->role) }}) &nbsp;|&nbsp; Period: <strong>{{ $periodLabel }}</strong></div>
    </div>

    <table class="summary">
        <tr>
            <td><div>Total Days</div><div class="num">{{ $counts['total'] }}</div></td>
            <td><div>Present</div><div class="num">{{ $counts['present'] }}</div></td>
            <td><div>Half Day</div><div class="num">{{ $counts['half_day'] }}</div></td>
            <td><div>Absent</div><div class="num">{{ $counts['absent'] }}</div></td>
            <td><div>Payable ({{ $payableDays }}/{{ $totalMonthDays }}d × {{ number_format($dailySalary, 0) }})</div><div class="num">Rs {{ number_format($payableSalary, 2) }}</div></td>
        </tr>
    </table>

    <table class="list">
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
                <td>{{ $r->work_date->format('d M Y') }}</td>
                <td>{{ $r->work_date->format('D') }}</td>
                <td>{{ $r->shift }}</td>
                <td>{{ \App\Models\StaffAttendance::STATUSES[$r->status] ?? $r->status }}</td>
                <td>{{ $r->check_in ?: '-' }}</td>
                <td>{{ $r->check_out ?: '-' }}</td>
                <td>{{ $r->notes ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="7" style="text-align:center; padding: 16px;">No records found for this period.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
