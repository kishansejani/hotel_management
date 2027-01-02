<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        NotificationController::markOrdersSeen($request->user()); // clears the sidebar badge

        $orders = $this->filteredQuery($request)
            ->paginate(25)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'tables' => DiningTable::orderBy('code')->get(),
        ]);
    }

    public function exportPdf(Request $request)
    {
        $orders = $this->filteredQuery($request)->get();
        $totalAmount = (float) $orders->sum('total');

        $pdf = Pdf::loadView('admin.orders.pdf', [
            'orders' => $orders,
            'totalAmount' => $totalAmount,
            'restaurantName' => Setting::get('restaurant_name'),
            'from' => $request->from ? Carbon::parse($request->from)->format('d-M-Y') : null,
            'to' => $request->to ? Carbon::parse($request->to)->format('d-M-Y') : null,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('Orders-Report-' . now()->format('d-M-Y') . '.pdf');
    }

    private function filteredQuery(Request $request)
    {
        return Order::with(['diningTable', 'items'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->payment, fn ($q, $p) => $q->where('payment_status', $p))
            ->when($request->table, fn ($q, $t) => $q->where('dining_table_id', $t))
            ->when($request->date, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->when($request->from, fn ($q, $f) => $q->whereDate('created_at', '>=', $f))
            ->when($request->to, fn ($q, $t) => $q->whereDate('created_at', '<=', $t))
            ->orderByDesc('order_number')
            ->orderByDesc('id');
    }

    /** Lightweight feed so the list refreshes live. */
    public function feed()
    {
        return response()->json([
            'latest_id' => Order::max('id'),
            'counts' => Order::whereDate('created_at', today())
                ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['diningTable', 'items']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Order::STATUSES))]]);
        $order->setStatus($data['status']);

        return back()->with('success', "Order #{$order->order_number} → {$order->status_label}");
    }

    public function markPaid(Request $request, Order $order)
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'cash_amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $total = (float) $order->total;
        $cashAmount = null;
        $onlineAmount = null;

        if ($data['method'] === 'split') {
            $cashAmount = min($total, max(0, (float) ($data['cash_amount'] ?? 0)));
            $onlineAmount = round($total - $cashAmount, 2);
        } elseif (in_array($data['method'], ['cash', 'counter'], true)) {
            $cashAmount = $total;
            $onlineAmount = 0;
        } elseif ($data['method'] === 'online') {
            $cashAmount = 0;
            $onlineAmount = $total;
        }

        $order->update([
            'payment_status' => 'paid',
            'payment_method' => $data['method'],
            'cash_amount' => $cashAmount,
            'online_amount' => $onlineAmount,
            'paid_at' => now(),
        ]);

        return back()->with('success', "Order #{$order->order_number} marked as paid.");
    }
}
