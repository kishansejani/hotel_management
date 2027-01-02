<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Services\SalesReport;
use App\Services\WhatsAppNotifier;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function index(Request $request, SalesReport $report)
    {
        $data = $this->buildReportData($request, $report);

        return view('admin.sales', $data + [
            'todayText' => $report->dailySummaryText(now()),
        ]);
    }

    public function exportPdf(Request $request, SalesReport $report)
    {
        $data = $this->buildReportData($request, $report);

        $pdf = Pdf::loadView('admin.sales-pdf', $data + [
            'restaurantName' => Setting::get('restaurant_name'),
        ])->setPaper('a4', 'portrait');

        $filename = 'Sales-Report-' . $data['from']->format('Ymd') . '-' . $data['to']->format('Ymd') . '.pdf';

        return $pdf->download($filename);
    }

    public function exportExcel(Request $request, SalesReport $report)
    {
        $data = $this->buildReportData($request, $report);
        $filename = 'Sales-Report-' . $data['from']->format('Ymd') . '-' . $data['to']->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM for proper Excel rendering
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, ['Spice Garden - Sales Report', $data['periodLabel']]);
            fputcsv($out, []);
            fputcsv($out, ['Summary']);
            fputcsv($out, ['Total Sales', number_format($data['total'], 2, '.', '')]);
            fputcsv($out, ['Orders', $data['orders']]);
            fputcsv($out, ['Average Order', number_format($data['avgOrder'], 2, '.', '')]);
            fputcsv($out, []);

            fputcsv($out, ['Daily Breakdown']);
            fputcsv($out, ['Date', 'Orders', 'Sales']);
            foreach ($data['daily'] as $row) {
                fputcsv($out, [$row['date'], $row['orders'], number_format($row['total'], 2, '.', '')]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Payments Received']);
            fputcsv($out, ['Method', 'Count', 'Total']);
            foreach ($data['byMethod'] as $b) {
                $label = Order::PAYMENT_METHODS[$b->payment_method] ?? ($b->payment_method ?: 'Other');
                fputcsv($out, [$label, $b->c, number_format($b->total, 2, '.', '')]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Top Items']);
            fputcsv($out, ['#', 'Item', 'Qty Sold', 'Revenue']);
            foreach ($data['topItems'] as $i => $t) {
                fputcsv($out, [$i + 1, $t->name, $t->qty, number_format($t->revenue, 2, '.', '')]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function sendReport(SalesReport $report, WhatsAppNotifier $whatsapp)
    {
        $whatsapp->send($report->dailySummaryText(now()));

        return back()->with('success', 'Daily report sent successfully on WhatsApp.');
    }

    private function buildReportData(Request $request, SalesReport $report): array
    {
        $hasCustom = $request->filled('from') || $request->filled('to');

        if ($hasCustom) {
            $from = $request->filled('from')
                ? Carbon::parse($request->from)->startOfDay()
                : Carbon::parse($request->to)->startOfDay();
            $to = $request->filled('to')
                ? Carbon::parse($request->to)->endOfDay()
                : $from->copy()->endOfDay();

            if ($from->gt($to)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }

            $days = max(1, (int) $from->copy()->startOfDay()->diffInDays($to->copy()->startOfDay()) + 1);
            $periodLabel = $from->isSameDay($to)
                ? $from->format('d-M-Y')
                : $from->format('d-M-Y') . ' – ' . $to->format('d-M-Y');
        } else {
            $days = in_array((int) $request->days, [7, 14, 30, 90], true) ? (int) $request->days : 30;
            $from = now()->subDays($days - 1)->startOfDay();
            $to = now()->endOfDay();
            $periodLabel = match ($days) {
                7 => 'Last 7 days (1 Week)',
                14 => 'Last 14 days',
                30 => 'Last 30 days (1 Month)',
                90 => 'Last 90 days (3 Months)',
            };
        }

        $prevFrom = $from->copy()->subDays($days);
        $prevTo = $from->copy()->subSecond();

        $current = $report->totalBetween($from, $to);
        $previous = $report->totalBetween($prevFrom, $prevTo);
        $orders = $report->countBetween($from, $to);

        $byMethod = Order::where('payment_status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw('payment_method, SUM(total) as total, COUNT(*) as c')
            ->groupBy('payment_method')
            ->get();

        $expensesTotal = (float) \App\Models\Expense::whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])->sum('amount');
        $netProfit = $current - $expensesTotal;

        return [
            'days' => $hasCustom ? null : $days,
            'daysCount' => $days,
            'hasCustom' => $hasCustom,
            'from' => $from,
            'to' => $to,
            'periodLabel' => $periodLabel,
            'total' => $current,
            'previous' => $previous,
            'growth' => SalesReport::growth($current, $previous),
            'orders' => $orders,
            'avgOrder' => $orders ? $current / $orders : 0,
            'expensesTotal' => $expensesTotal,
            'netProfit' => $netProfit,
            'daily' => $report->dailyBetween($from, $to),
            'topItems' => $report->topItems($from, $to, 20),
            'byMethod' => $byMethod,
        ];
    }
}
