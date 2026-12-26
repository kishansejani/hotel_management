<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        NotificationController::markPaymentsSeen($request->user()); // clears the sidebar badge

        $hasCustom = $request->filled('from') || $request->filled('to');
        $period = $hasCustom ? 'custom' : (in_array($request->period, ['today', 'week', 'month', 'all'], true) ? $request->period : 'month');
        $method = in_array($request->method, ['online', 'cash', 'counter', 'split'], true) ? $request->method : '';

        $from = null;
        $to = null;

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
        } else {
            $from = match ($period) {
                'today' => now()->startOfDay(),
                'week' => now()->subDays(7)->startOfDay(),
                'month' => now()->subDays(30)->startOfDay(),
                default => null,
            };
        }

        $paidOrdersQuery = Order::with(['diningTable'])
            ->where('payment_status', 'paid')
            ->when($from && $to, fn ($q) => $q->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$from, $to]))
            ->when($from && ! $to, fn ($q) => $q->whereRaw('COALESCE(paid_at, created_at) >= ?', [$from]));

        // Summary totals across the selected period (regardless of method filter)
        $allPaid = (clone $paidOrdersQuery)->get();
        $cashTotal = 0.0;
        $onlineTotal = 0.0;

        foreach ($allPaid as $o) {
            if ($o->payment_method === 'split') {
                $cashTotal += (float) ($o->cash_amount ?? 0);
                $onlineTotal += (float) ($o->online_amount ?? max(0, (float) $o->total - (float) ($o->cash_amount ?? 0)));
            } elseif ($o->payment_method === 'online') {
                $onlineTotal += (float) $o->total;
            } else {
                $cashTotal += (float) $o->total;
            }
        }

        $orders = (clone $paidOrdersQuery)
            ->when($method, function ($q, $m) {
                if ($m === 'cash') {
                    $q->whereIn('payment_method', ['cash', 'counter']);
                } else {
                    $q->where('payment_method', $m);
                }
            })
            ->orderByRaw('COALESCE(paid_at, created_at) DESC')
            ->paginate(25)
            ->withQueryString();

        // Map razorpay payment records by id for displaying provider IDs when available
        $razorpayIds = Payment::whereIn('id', $orders->pluck('payment_id')->filter())->get()->keyBy('id');

        $unpaidOrders = Order::with('diningTable')
            ->where('payment_status', '!=', 'paid')
            ->where('status', '!=', 'cancelled')
            ->latest()
            ->take(30)
            ->get();

        $pendingTotal = (float) Order::where('payment_status', '!=', 'paid')
            ->where('status', '!=', 'cancelled')
            ->sum('total');

        $pendingCount = Order::where('payment_status', '!=', 'paid')
            ->where('status', '!=', 'cancelled')
            ->count();

        return view('admin.payments', [
            'orders' => $orders,
            'razorpayIds' => $razorpayIds,
            'unpaidOrders' => $unpaidOrders,
            'period' => $period,
            'hasCustom' => $hasCustom,
            'from' => $from,
            'to' => $to,
            'method' => $method,
            'cashTotal' => $cashTotal,
            'onlineTotal' => $onlineTotal,
            'grandTotal' => $cashTotal + $onlineTotal,
            'paidCount' => $allPaid->count(),
            'pendingTotal' => $pendingTotal,
            'pendingCount' => $pendingCount,
        ]);
    }
}
