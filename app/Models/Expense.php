<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    public const CATEGORIES = [
        'Groceries & Vegetables',
        'Dairy & Paneer',
        'Gas & Utilities',
        'Staff Salary',
        'Rent & Maintenance',
        'Packaging',
        'Other',
    ];

    protected $fillable = [
        'title', 'category', 'amount', 'expense_date', 'notes', 'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'expense_date' => 'date',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
