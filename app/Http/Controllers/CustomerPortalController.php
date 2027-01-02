<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Review;
use App\Models\TableSlot;
use App\Services\QrCode;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CustomerPortalController extends Controller
{
    private function customer()
    {
        return Auth::guard('customer')->user();
    }

    public function home(QrCode $qr)
    {
        $customer = $this->customer();
        $tables = DiningTable::where('is_active', true)->orderBy('code')->get();
        $upcomingSlots = TableSlot::with(['diningTable', 'items'])
            ->where('customer_id', $customer->id)
            ->whereIn('status', ['booked', 'checked_in'])
            ->whereDate('booking_date', '>=', today())
            ->orderBy('booking_date')
            ->orderBy('start_time')
            ->take(5)
            ->get();

        return view('customer.portal.home', compact('customer', 'tables', 'upcomingSlots', 'qr'));
    }

    public function slots(Request $request)
    {
        $customer = $this->customer();
        $tables = DiningTable::where('is_active', true)->orderBy('code')->get();
        $selectedTable = $tables->firstWhere('id', (int) $request->table) ?? $tables->first();
        $date = $request->date && strtotime($request->date) ? Carbon::parse($request->date)->toDateString() : today()->toDateString();

        $slotData = $selectedTable
            ? TableSlot::slotsForTableAndDate($selectedTable->id, $date)
            : ['available' => [], 'booked' => []];

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->with(['menuItems' => fn ($q) => $q->where('is_available', true)->orderBy('sort_order')->orderBy('name')])
            ->get()
            ->filter(fn ($c) => $c->menuItems->isNotEmpty());

        $closedDates = \App\Models\SlotOverride::where('is_closed', true)
            ->whereDate('override_date', '>=', today())
            ->orderBy('override_date')
            ->get()
            ->map(fn ($o) => [
                'date' => $o->override_date->toDateString(),
                'formatted' => $o->override_date->format('d-M-Y'),
                'label' => $o->label ?: 'Closed',
            ])
            ->values();

        return view('customer.portal.slots', compact('customer', 'tables', 'selectedTable', 'date', 'slotData', 'categories', 'closedDates'));
    }

    public function availability(Request $request)
    {
        $request->validate([
            'table_id' => ['nullable', 'exists:dining_tables,id'],
            'table_ids' => ['nullable', 'string'],
            'date' => ['required', 'date'],
        ]);

        $date = Carbon::parse($request->date)->toDateString();
        $ids = collect(explode(',', (string) $request->input('table_ids', '')))
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->whenEmpty(fn () => collect([(int) $request->table_id])->filter());

        if ($ids->count() <= 1) {
            return response()->json(TableSlot::slotsForTableAndDate((int) $ids->first(), $date));
        }

        $all = $ids->map(fn ($id) => TableSlot::slotsForTableAndDate($id, $date));
        $first = $all->first();
        $commonAvailable = collect($first['available'])->filter(function ($slot) use ($all) {
            return $all->every(fn ($res) => collect($res['available'])->contains('start', $slot['start']));
        })->values();

        $allBooked = $all->flatMap(fn ($res) => $res['booked'])->unique('id')->values();

        return response()->json([
            'available' => $commonAvailable,
            'booked' => $allBooked,
            'hours' => $first['hours'] ?? null,
        ]);
    }

    public function bookSlot(Request $request)
    {
        $customer = $this->customer();

        $data = $request->validate([
            'dining_table_id' => ['nullable', 'exists:dining_tables,id'],
            'dining_table_ids' => ['nullable', 'array', 'min:1'],
            'dining_table_ids.*' => ['integer', 'exists:dining_tables,id'],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $tableIds = collect($data['dining_table_ids'] ?? [])
            ->whenEmpty(fn () => collect([$data['dining_table_id'] ?? null])->filter())
            ->unique()
            ->values();

        if ($tableIds->isEmpty()) {
            return back()->withErrors(['dining_table_ids' => 'Please select at least one table.']);
        }

        $date = Carbon::parse($data['booking_date'])->toDateString();
        $hours = TableSlot::hoursForDate($date);
        if ($hours['is_closed']) {
            return back()->withErrors(['booking_date' => 'Restaurant is closed on this date' . ($hours['label'] ? ' (' . $hours['label'] . ')' : '') . '.']);
        }

        $start = Carbon::parse($date . ' ' . $data['start_time']);
        $end = $start->copy()->addMinutes(TableSlot::DURATION_MINUTES);

        if ($date === today()->toDateString() && $start->lte(now())) {
            return back()->withErrors(['start_time' => 'Please select a future time slot.']);
        }

        $bookedSlots = DB::transaction(function () use ($customer, $data, $tableIds, $date, $start, $end) {
            $existing = TableSlot::whereIn('dining_table_id', $tableIds)
                ->whereDate('booking_date', $date)
                ->whereIn('status', ['booked', 'checked_in'])
                ->lockForUpdate()
                ->get();

            foreach ($existing as $b) {
                $bStart = Carbon::parse($date . ' ' . $b->start_time);
                $bEnd = Carbon::parse($date . ' ' . $b->end_time);
                if ($start->lt($bEnd) && $end->gt($bStart)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'start_time' => 'One of the selected tables was just booked for this time. Please pick another slot.',
                    ]);
                }
            }

            $itemsInput = collect($data['items'] ?? [])->filter(fn ($i) => (int) $i['qty'] > 0);
            $menuItems = MenuItem::whereIn('id', $itemsInput->pluck('id'))->get()->keyBy('id');

            $preTotal = 0;
            $rows = [];
            foreach ($itemsInput as $line) {
                $mi = $menuItems->get($line['id']);
                if (! $mi) {
                    continue;
                }
                $qty = (int) $line['qty'];
                $lineTotal = round((float) $mi->price * $qty, 2);
                $preTotal += $lineTotal;
                $rows[] = [
                    'menu_item_id' => $mi->id,
                    'name' => $mi->name,
                    'price' => $mi->price,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                ];
            }

            $created = collect();
            foreach ($tableIds as $idx => $tid) {
                $slot = TableSlot::create([
                    'dining_table_id' => $tid,
                    'customer_id' => $customer->id,
                    'customer_name' => $customer->display_name,
                    'customer_phone' => $customer->phone,
                    'booking_date' => $date,
                    'start_time' => $start->format('H:i:s'),
                    'end_time' => $end->format('H:i:s'),
                    'buffer_minutes' => TableSlot::BUFFER_MINUTES,
                    'status' => 'booked',
                    'notes' => $data['notes'] ?? null,
                    'pre_order_total' => $idx === 0 ? $preTotal : 0,
                ]);

                if ($idx === 0 && $rows) {
                    $slot->items()->createMany($rows);
                }
                $created->push($slot);
            }

            return $created;
        });

        $slot = $bookedSlots->first();
        $tableNames = DiningTable::whereIn('id', $tableIds)->orderBy('code')->pluck('name')->implode(', ');

        app(\App\Services\WhatsAppNotifier::class)->customerSlotConfirmed(
            $customer->phone,
            $customer->display_name,
            $tableNames,
            $slot->booking_date->format('d-M-Y'),
            $slot->time_range
        );

        return redirect()->route('customer.portal.history')
            ->with('success', "Slot booked ({$tableNames}) for {$slot->time_range}!");
    }

    public function cancelSlot(Request $request, TableSlot $slot)
    {
        abort_unless($slot->customer_id === $this->customer()->id, 403);

        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:255'],
        ]);

        if ($slot->status === 'booked') {
            $slot->update([
                'status' => 'cancelled',
                'cancel_reason' => trim($data['cancel_reason']),
            ]);
        }

        return back()->with('success', 'Slot booking cancelled.');
    }

    public function history()
    {
        $customer = $this->customer();

        $slots = TableSlot::with(['diningTable', 'items'])
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                    ->orWhere('customer_phone', $customer->phone);
            })
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->get();

        $orders = Order::with(['diningTable', 'items'])
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                    ->orWhere('customer_phone', $customer->phone);
            })
            ->orderByDesc('id')
            ->get();

        return view('customer.portal.history', compact('customer', 'slots', 'orders'));
    }

    public function reviews()
    {
        $customer = $this->customer();
        $reviews = Review::with('diningTable')
            ->where('customer_name', $customer->display_name)
            ->latest()
            ->get();
        $tables = DiningTable::where('is_active', true)->orderBy('code')->get();

        return view('customer.portal.reviews', compact('customer', 'reviews', 'tables'));
    }

    public function storeReview(Request $request)
    {
        $customer = $this->customer();
        $data = $request->validate([
            'dining_table_id' => ['nullable', 'exists:dining_tables,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::create([
            'dining_table_id' => $data['dining_table_id'] ?: DiningTable::value('id'),
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
            'customer_name' => $customer->display_name,
        ]);

        return back()->with('success', 'Thank you for your review!');
    }

    public function profile()
    {
        return view('customer.portal.profile', ['customer' => $this->customer()]);
    }

    public function updateProfile(Request $request)
    {
        $customer = $this->customer();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'pincode' => ['nullable', 'string', 'max:15'],
            'profile_photo' => ['nullable', 'image', 'max:3072'],
        ]);

        if ($request->hasFile('profile_photo')) {
            if ($customer->profile_photo) {
                Storage::disk('public')->delete($customer->profile_photo);
            }
            $data['profile_photo'] = $request->file('profile_photo')->store('customers', 'public');
        }

        $customer->update($data);

        return back()->with('success', 'Profile updated successfully.');
    }
}
