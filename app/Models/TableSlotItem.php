<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableSlotItem extends Model
{
    protected $fillable = [
        'table_slot_id', 'menu_item_id', 'name', 'price', 'quantity', 'line_total',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(TableSlot::class, 'table_slot_id');
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }
}
