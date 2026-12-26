<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Setting;
use App\Models\SlotOverride;
use App\Models\TableSlot;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SlotController extends Controller
{
    public function index(Request $request)
    {
        $slots = TableSlot::with(['diningTable', 'items'])
            ->when($request->date, fn ($q, $d) => $q->whereDate('booking_date', $d))
            ->when($request->table, fn ($q, $t) => $q->where('dining_table_id', $t))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, function ($q, $s) {
                $q->where(function ($sub) use ($s) {
                    $sub->where('customer_name', 'like', "%{$s}%")
                        ->orWhere('customer_phone', 'like', "%{$s}%");
                });
            })
            ->orderByDesc('booking_date')
            ->orderBy('start_time')
            ->paginate(25)
            ->withQueryString();

        $todayCount = TableSlot::whereDate('booking_date', today())->whereIn('status', ['booked', 'checked_in'])->count();
        $upcomingCount = TableSlot::whereDate('booking_date', '>=', today())->whereIn('status', ['booked', 'checked_in'])->count();
        $todayPreOrder = (float) TableSlot::whereDate('booking_date', today())->where('status', '!=', 'cancelled')->sum('pre_order_total');
        $completedCount = TableSlot::where('status', 'completed')->count();

        return view('admin.slots.index', [
            'slots' => $slots,
            'tables' => DiningTable::orderBy('code')->get(),
            'todayCount' => $todayCount,
            'upcomingCount' => $upcomingCount,
            'todayPreOrder' => $todayPreOrder,
            'completedCount' => $completedCount,
            'openTime' => Setting::get('slot_open_time') ?: '11:00',
            'closeTime' => Setting::get('slot_close_time') ?: '22:00',
            'overrides' => SlotOverride::whereDate('override_date', '>=', today())->orderBy('override_date')->get(),
        ]);
    }

    public function updateStatus(Request $request, TableSlot $slot)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(TableSlot::STATUSES))],
        ]);

        $slot->update(['status' => $data['status']]);

        return back()->with('success', 'Slot status updated.');
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'slot_open_time' => ['required', 'date_format:H:i'],
            'slot_close_time' => ['required', 'date_format:H:i'],
        ]);

        Setting::put($data);

        return back()->with('success', 'Default slot hours updated.');
    }

    public function saveOverride(Request $request)
    {
        $data = $request->validate([
            'override_date' => ['required', 'date', 'after_or_equal:today'],
            'open_time' => ['nullable', 'date_format:H:i'],
            'close_time' => ['nullable', 'date_format:H:i'],
            'label' => ['nullable', 'string', 'max:100'],
        ]);

        SlotOverride::updateOrCreate(
            ['override_date' => $data['override_date']],
            [
                'open_time' => $data['open_time'] ?: '11:00',
                'close_time' => $data['close_time'] ?: '22:00',
                'is_closed' => $request->boolean('is_closed'),
                'label' => $data['label'] ?? null,
            ]
        );

        return back()->with('success', 'Special date slot hours saved.');
    }

    public function deleteOverride(SlotOverride $override)
    {
        $override->delete();

        return back()->with('success', 'Date override removed.');
    }
}
