<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private WhatsAppNotifier $whatsapp) {}

    /**
     * @param  array<int, array{id:int, qty:int, notes?:string|null}>  $lines
     */
    public function place(?DiningTable $table, array $lines, ?string $notes = null, ?string $customerName = null, ?string $customerPhone = null, ?int $customerId = null, string $orderType = 'dine_in'): Order
    {
        $lowStock = []; // items that just crossed the low-stock threshold

        $order = DB::transaction(function () use ($table, $lines, $notes, $customerName, $customerPhone, $customerId, $orderType, &$lowStock) {
            $ids = collect($lines)->pluck('id')->unique();
            $items = MenuItem::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            $rows = [];
            foreach ($lines as $line) {
                $item = $items->get($line['id']);
                $qty = max(1, (int) $line['qty']);

                if (! $item || ! $item->isOrderable()) {
                    throw ValidationException::withMessages([
                        'items' => ($item?->name ?? 'An item').' is not available right now.',
                    ]);
                }
                if ($item->stock !== null && $item->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Only {$item->stock} portion(s) of {$item->name} left.",
                    ]);
                }

                $unitPrice = (float) $item->price;
                $displayName = $item->name;
                if (! empty($line['variant']) && is_array($item->variants)) {
                    $matched = collect($item->variants)->firstWhere('name', $line['variant']);
                    if ($matched) {
                        $unitPrice = (float) $matched['price'];
                        $displayName .= ' (' . $matched['name'] . ')';
                    }
                }
                if (! empty($line['jain']) && $item->jain_available) {
                    $displayName .= ' [Jain]';
                }

                $lineTotal = round($unitPrice * $qty, 2);
                $subtotal += $lineTotal;
                $rows[] = [
                    'menu_item_id' => $item->id,
                    'name' => $displayName,
                    'price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'notes' => $line['notes'] ?? null,
                ];

                if ($item->stock !== null) {
                    $wasLow = $item->isLowStock();
                    $item->decrement('stock', $qty);
                    if (! $wasLow && $item->isLowStock()) {
                        $lowStock[$item->id] = $item;
                    }
                    if ($item->stock <= 0) {
                        $item->update(['is_available' => false]);
                    }
                }
            }

            $taxPercent = (float) Setting::get('tax_percent');
            $tax = round($subtotal * $taxPercent / 100, 2);

            $order = Order::create([
                'order_number' => Order::nextNumber(),
                'dining_table_id' => $table?->id,
                'order_type' => $orderType,
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'status' => 'received',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
                'notes' => $notes,
            ]);
            $order->items()->createMany($rows);

            return $order;
        });

        $order->load('items', 'diningTable');
        $this->whatsapp->newOrder($order);
        $this->whatsapp->customerOrderPlaced($order);

        foreach ($lowStock as $item) {
            $this->whatsapp->lowStock($item);
        }

        return $order;
    }

    /** Bill for everything the table has ordered since the last payment. */
    public function billFor(DiningTable $table): array
    {
        $orders = $table->openOrders()->with('items')->orderBy('created_at')->get();

        return $this->summarizeOrders($orders);
    }

    /** Bill summary for a specific Payment record. */
    public function billForPayment(\App\Models\Payment $payment): array
    {
        $orders = Order::whereIn('id', $payment->order_ids ?? [])
            ->with('items')
            ->orderBy('created_at')
            ->get();

        return $this->summarizeOrders($orders, $payment);
    }

    private function summarizeOrders(\Illuminate\Support\Collection $orders, ?\App\Models\Payment $payment = null): array
    {
        $lines = $orders->flatMap->items
            ->groupBy(fn ($i) => $i->name.'|'.$i->price)
            ->map(fn ($group) => [
                'name' => $group->first()->name,
                'price' => (float) $group->first()->price,
                'qty' => $group->sum('quantity'),
                'total' => (float) $group->sum('line_total'),
            ])->values();

        $paymentStatus = $payment?->status === 'paid'
            ? 'paid'
            : ($orders->contains('payment_status', 'requested') ? 'requested' : 'unpaid');

        $subtotal = (float) $orders->sum('subtotal');
        $tax = (float) $orders->sum('tax');
        $discount = (float) $orders->sum('discount_amount');
        $couponCode = $orders->firstWhere('coupon_code', '!=', null)?->coupon_code;
        $total = max(0, round((float) $orders->sum('total') - $discount, 2));

        return [
            'orders' => $orders,
            'lines' => $lines,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'discount' => $discount,
            'coupon_code' => $couponCode,
            'total' => $total,
            'tax_percent' => (float) Setting::get('tax_percent'),
            'payment_status' => $paymentStatus,
            'payment' => $payment,
        ];
    }

    public function markTablePaid(DiningTable $table, ?string $method = null): int
    {
        $orders = $table->openOrders()->get();

        $paidCount = $orders->each(function (Order $order) use ($method) {
            $order->update([
                'payment_status' => 'paid',
                'payment_method' => $method ?? $order->payment_method ?? 'cash',
                'paid_at' => now(),
            ]);
        })->count();

        if ($paidCount > 0) {
            $total = Setting::money(max(0, (float) $orders->sum('total') - (float) $orders->sum('discount_amount')));
            $orderNums = $orders->pluck('order_number')->map(fn ($n) => '#' . $n)->implode(', ');
            $methodKey = $method ?? $orders->first()?->payment_method ?? 'cash';
            $methodLabel = Order::PAYMENT_METHODS[$methodKey] ?? ucfirst($methodKey);

            $byPhone = $orders->filter(fn ($o) => filled($o->customer_phone))->groupBy('customer_phone');
            foreach ($byPhone as $phone => $custOrders) {
                $custName = $custOrders->first()->customer_name;
                $this->whatsapp->customerPaymentThankYou($phone, $custName, $table->name, $orderNums, $total, $methodLabel);
            }
        }

        if ($paidCount > 0 && request()->hasSession()) {
            session()->forget("guest:{$table->code}");
        }

        return $paidCount;
    }
}
