<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TableSlot extends Model
{
    public const STATUSES = [
        'booked' => 'Booked',
        'checked_in' => 'Checked In',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const BUFFER_MINUTES = 0;
    public const DURATION_MINUTES = 60;

    protected $fillable = [
        'dining_table_id', 'customer_id', 'customer_name', 'customer_phone',
        'booking_date', 'start_time', 'end_time', 'buffer_minutes',
        'status', 'cancel_reason', 'notes', 'pre_order_total',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'pre_order_total' => 'decimal:2',
    ];

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TableSlotItem::class);
    }

    public function getTimeRangeAttribute(): string
    {
        $start = Carbon::createFromFormat('H:i:s', strlen($this->start_time) === 5 ? $this->start_time . ':00' : $this->start_time);
        $end = Carbon::createFromFormat('H:i:s', strlen($this->end_time) === 5 ? $this->end_time . ':00' : $this->end_time);

        return $start->format('h:i A') . ' – ' . $end->format('h:i A');
    }

    public static function hoursForDate(string $date): array
    {
        $override = SlotOverride::whereDate('override_date', $date)->first();
        if ($override) {
            return [
                'is_closed' => $override->is_closed,
                'open' => substr((string) $override->open_time, 0, 5) ?: '11:00',
                'close' => substr((string) $override->close_time, 0, 5) ?: '22:00',
                'label' => $override->label,
            ];
        }

        return [
            'is_closed' => false,
            'open' => Setting::get('slot_open_time') ?: '11:00',
            'close' => Setting::get('slot_close_time') ?: '22:00',
            'label' => null,
        ];
    }

    /**
     * Generate 1-hour slots using default or date-override opening/closing hours
     * and split into available vs booked taking into account a 10-minute buffer.
     */
    public static function slotsForTableAndDate(int $tableId, string $date): array
    {
        $hours = static::hoursForDate($date);

        $booked = static::where('dining_table_id', $tableId)
            ->whereDate('booking_date', $date)
            ->whereIn('status', ['booked', 'checked_in'])
            ->orderBy('start_time')
            ->get();

        if ($hours['is_closed']) {
            return [
                'available' => [],
                'booked' => $booked->map(fn (self $b) => [
                    'id' => $b->id,
                    'label' => $b->time_range,
                    'buffer_until' => Carbon::parse($date . ' ' . $b->end_time)->addMinutes((int) $b->buffer_minutes)->format('h:i A'),
                    'status' => self::STATUSES[$b->status] ?? $b->status,
                ])->values(),
                'hours' => $hours,
            ];
        }

        $available = [];
        $now = now();
        $isToday = $date === $now->toDateString();

        $cursor = Carbon::parse($date . ' ' . $hours['open']);
        $closing = Carbon::parse($date . ' ' . $hours['close']);
        if ($closing->lte($cursor)) {
            $closing->addDay(); // supports past-midnight festival closing like 01:00
        }

        while ($cursor->copy()->addMinutes(self::DURATION_MINUTES)->lte($closing)) {
            $slotStart = $cursor->copy();
            $slotEnd = $cursor->copy()->addMinutes(self::DURATION_MINUTES);

            if ($isToday && $slotStart->lte($now)) {
                $cursor->addMinutes(self::DURATION_MINUTES);
                continue;
            }

            $overlaps = $booked->contains(function (self $b) use ($date, $slotStart, $slotEnd) {
                $bStart = Carbon::parse($date . ' ' . $b->start_time);
                $bEnd = Carbon::parse($date . ' ' . $b->end_time);

                return $slotStart->lt($bEnd) && $slotEnd->gt($bStart);
            });

            if (! $overlaps) {
                $available[] = [
                    'start' => $slotStart->format('H:i'),
                    'end' => $slotEnd->format('H:i'),
                    'label' => $slotStart->format('h:i A') . ' – ' . $slotEnd->format('h:i A'),
                ];
            }

            $cursor->addMinutes(self::DURATION_MINUTES);
        }

        return [
            'available' => $available,
            'booked' => $booked->map(fn (self $b) => [
                'id' => $b->id,
                'label' => $b->time_range,
                'buffer_until' => Carbon::parse($date . ' ' . $b->end_time)->addMinutes((int) $b->buffer_minutes)->format('h:i A'),
                'status' => self::STATUSES[$b->status] ?? $b->status,
            ])->values(),
            'hours' => $hours,
        ];
    }
}
