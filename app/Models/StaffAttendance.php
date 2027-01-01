<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffAttendance extends Model
{
    public const SHIFTS = ['Morning', 'Evening', 'Full Day'];
    public const STATUSES = [
        'present' => 'Present',
        'half_day' => 'Half Day',
        'absent' => 'Absent',
    ];

    protected $fillable = [
        'user_id', 'work_date', 'shift', 'status', 'check_in', 'check_out', 'notes',
    ];

    protected $casts = [
        'work_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
