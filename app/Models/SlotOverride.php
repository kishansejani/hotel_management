<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlotOverride extends Model
{
    protected $fillable = [
        'override_date', 'open_time', 'close_time', 'is_closed', 'label',
    ];

    protected $casts = [
        'override_date' => 'date',
        'is_closed' => 'boolean',
    ];
}
