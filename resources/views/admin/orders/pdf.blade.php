<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; color: #1c1917; font-size: 11px; }
    .hdr { border-bottom: 2px solid #1f6f43; padding-bottom: 8px; margin-bottom: 14px; }
    .title { font-size: 18px; font-weight: bold; color: #1f6f43; }
    .sub { font-size: 11px; color: #57534e; margin-top: 3px; }
    .summary { width: 100%; margin-bottom: 12px; border-collapse: collapse; }
    .summary td { border: 1px solid #e7e5e4; padding: 8px 12px; }
    .summary .num { font-size: 15px; font-weight: bold; color: #1f6f43; }
    table.list { width: 100%; border-collapse: collapse; }
    table.list th { background: #f5f5f4; text-align: left; padding: 7px 6px; border-bottom: 1px solid #d6d3d1; font-size: 10px; text-transform: uppercase; }
    table.list td { padding: 6px; border-bottom: 1px solid #e7e5e4; vertical-align: top; }
</style>
</head>
<body>
    <div class="hdr">
        <div class="title">{{ $restaurantName }} — Orders Report</div>
        <div class="sub">
            @if ($from || $to)
                Period: <strong>{{ $from ?: 'Start' }} – {{ $to ?: 'Today' }}</strong> &nbsp;|&nbsp;
            @endif
            Generated: {{ now()->format('d-M-Y, h:i A') }}
        </div>
    </div>

    <table class="summary">
        <tr>
            <td><div>Total Orders</div><div class="num">{{ $orders->count() }}</div></td>
            <td><div>Total Amount</div><div class="num">{{ \App\Models\Setting::money($totalAmount) }}</div></td>
        </tr>
    </table>

    <table class="list">
        <thead>
            <tr>
                <th>Order</th>
                <th>Table</th>
                <th>Customer</th>
                <th>Items</th>
                <th>Status</th>
                <th>Payment</th>
                <th>Total</th>
                <th>Date &amp; Time</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td><strong>#{{ $o->order_number }}</strong></td>
                <td>{{ $o->diningTable?->name ?? '—' }}</td>
                <td>
                    {{ $o->customer_name ?: '—' }}
                    @if ($o->customer_phone)<br><span style="color:#78716c;font-size:10px;">{{ $o->customer_phone }}</span>@endif
                </td>
                <td>{{ $o->items->map(fn ($i) => $i->quantity . 'x ' . $i->name)->implode(', ') }}</td>
                <td>{{ $o->status_label }}</td>
                <td>{{ ucfirst($o->payment_status) }} @if($o->payment_method) ({{ \App\Models\Order::PAYMENT_METHODS[$o->payment_method] ?? $o->payment_method }}) @endif</td>
                <td><strong>{{ \App\Models\Setting::money($o->total) }}</strong></td>
                <td>{{ $o->created_at->format('d-M-Y, h:i A') }}</td>
            </tr>
        @empty
            <tr><td colspan="8" style="text-align:center; padding: 16px;">No orders found for the selected filters.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
