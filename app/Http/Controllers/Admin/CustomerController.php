<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('customer_visits as cv')
            ->join('dining_tables as dt', 'dt.id', '=', 'cv.dining_table_id')
            ->when($request->date, fn ($q, $d) => $q->whereDate('cv.visit_date', $d))
            ->when($request->table, fn ($q, $t) => $q->where('cv.dining_table_id', $t))
            ->when($request->q, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('cv.name', 'like', "%{$s}%")
                        ->orWhere('cv.phone', 'like', "%{$s}%");
                });
            })
            ->select([
                'cv.id',
                'cv.visit_date',
                'cv.name',
                'cv.phone',
                'cv.dining_table_id',
                'dt.name as table_name',
                'cv.created_at',
            ])
            ->orderByDesc('cv.visit_date')
            ->orderByDesc('cv.id');

        $visits = $query->paginate(25)->withQueryString();

        // Aggregate orders & total bill per (visit_date, dining_table_id, customer_phone)
        $orderStats = Order::where('status', '!=', 'cancelled')
            ->whereNotNull('customer_phone')
            ->selectRaw('DATE(created_at) as vdate, dining_table_id, customer_phone, COUNT(*) as orders_count, SUM(total) as total_bill')
            ->groupByRaw('DATE(created_at), dining_table_id, customer_phone')
            ->get()
            ->keyBy(fn ($r) => $r->vdate . '|' . $r->dining_table_id . '|' . $r->customer_phone);

        $visits->getCollection()->transform(function ($v) use ($orderStats) {
            $key = $v->visit_date . '|' . $v->dining_table_id . '|' . $v->phone;
            $stat = $orderStats->get($key);
            $v->orders_count = (int) ($stat->orders_count ?? 0);
            $v->total_bill = (float) ($stat->total_bill ?? 0);

            return $v;
        });

        $totalCustomers = DB::table('customer_visits')->count();
        $todayCustomers = DB::table('customer_visits')->whereDate('visit_date', today())->count();
        $totalCustomerOrders = Order::where('status', '!=', 'cancelled')->whereNotNull('customer_phone')->count();
        $totalCustomerBill = (float) Order::where('status', '!=', 'cancelled')->whereNotNull('customer_phone')->sum('total');

        return view('admin.customers.index', [
            'visits' => $visits,
            'tables' => DiningTable::orderBy('code')->get(),
            'totalCustomers' => $totalCustomers,
            'todayCustomers' => $todayCustomers,
            'totalCustomerOrders' => $totalCustomerOrders,
            'totalCustomerBill' => $totalCustomerBill,
        ]);
    }
}
