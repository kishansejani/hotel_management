<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class SalesReport
{
    /** Orders that count as sales (not cancelled). */
    private function sales()
    {
        return Order::query()->where('status', '!=', 'cancelled');
    }

    public function totalBetween(Carbon $from, Carbon $to): float
    {
        return (float) $this->sales()->whereBetween('created_at', [$from, $to])->sum('total');
    }

    public function countBetween(Carbon $from, Carbon $to): int
    {
        return $this->sales()->whereBetween('created_at', [$from, $to])->count();
    }

    public static function growth(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }

    /** Daily totals for the last $days days, oldest first. */
    public function daily(int $days = 14): array
    {
        return $this->dailyBetween(now()->subDays($days - 1)->startOfDay(), now()->startOfDay());
    }

    /** Daily totals between $from and $to (inclusive), oldest first. */
    public function dailyBetween(Carbon $from, Carbon $to): array
    {
        $start = $from->copy()->startOfDay();
        $end = $to->copy()->endOfDay();

        $rows = $this->sales()
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at', 'total'])
            ->groupBy(fn ($o) => $o->created_at->toDateString())
            ->map(fn ($g) => ['total' => (float) $g->sum('total'), 'orders' => $g->count()]);

        $out = [];
        foreach (CarbonPeriod::create($start, $to->copy()->startOfDay()) as $day) {
            $key = $day->toDateString();
            $out[] = [
                'date' => $key,
                'label' => $day->format('d-M-Y'),
                'total' => $rows[$key]['total'] ?? 0,
                'orders' => $rows[$key]['orders'] ?? 0,
            ];
        }

        return $out;
    }

    public function topItems(Carbon $from, Carbon $to, int $limit = 5)
    {
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled')->whereBetween('created_at', [$from, $to]))
            ->selectRaw('name, SUM(quantity) as qty, SUM(line_total) as revenue')
            ->groupBy('name')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get();
    }

    /** Text for the automatic daily WhatsApp report. */
    public function dailySummaryText(Carbon $day): string
    {
        $from = $day->copy()->startOfDay();
        $to = $day->copy()->endOfDay();
        $total = $this->totalBetween($from, $to);
        $count = $this->countBetween($from, $to);
        $prev = $this->totalBetween($from->copy()->subDay(), $to->copy()->subDay());
        $growth = self::growth($total, $prev);

        $paid = Order::where('payment_status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->get(['total', 'payment_method', 'cash_amount', 'online_amount']);

        $cash = 0.0;
        $online = 0.0;
        foreach ($paid as $o) {
            if ($o->payment_method === 'split') {
                $cash += (float) ($o->cash_amount ?? 0);
                $online += (float) ($o->online_amount ?? max(0, (float) $o->total - (float) ($o->cash_amount ?? 0)));
            } elseif ($o->payment_method === 'online') {
                $online += (float) $o->total;
            } else {
                $cash += (float) $o->total;
            }
        }

        $top = $this->topItems($from, $to, 5)
            ->values()
            ->map(fn ($i, $idx) => ($idx + 1) . ". {$i->name} × {$i->qty} (" . \App\Models\Setting::money($i->revenue) . ')')
            ->implode("\n");

        $name = \App\Models\Setting::get('restaurant_name') ?: config('app.name');

        return implode("\n", array_filter([
            "*{$name} — Daily Sales Report*",
            "Date: *{$day->format('d-M-Y')}*",
            '━━━━━━━━━━━━━━━━━━',
            '*Summary*',
            '• Total Orders: *' . $count . '*',
            '• Total Sales: *' . \App\Models\Setting::money($total) . '*',
            '• Cash: *' . \App\Models\Setting::money($cash) . '*  |  Online: *' . \App\Models\Setting::money($online) . '*',
            $growth !== null ? '• vs Yesterday: *' . ($growth >= 0 ? '+' : '') . $growth . '%*' : null,
            $top ? "\n*Top Selling Items*\n" . $top : null,
            '━━━━━━━━━━━━━━━━━━',
            "_Sent by {$name}_",
        ]));
    }
}
