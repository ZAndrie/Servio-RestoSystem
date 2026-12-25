<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShiftCloseout extends Model
{
    protected $fillable = [
        'branch_id',
        'shift_date',
        'closed_by',
        'opening_float',
        'expected_cash',
        'actual_cash',
        'cash_variance',
        'expected_gcash',
        'expected_card',
        'gross_sales',
        'discounts_total',
        'refunds_total',
        'net_sales',
        'order_count',
        'notes',
        'closed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'shift_date' => 'string',
            'opening_float' => 'decimal:2',
            'expected_cash' => 'decimal:2',
            'actual_cash' => 'decimal:2',
            'cash_variance' => 'decimal:2',
            'expected_gcash' => 'decimal:2',
            'expected_card' => 'decimal:2',
            'gross_sales' => 'decimal:2',
            'discounts_total' => 'decimal:2',
            'refunds_total' => 'decimal:2',
            'net_sales' => 'decimal:2',
            'order_count' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $closeout): void {
            if ($closeout->branch_id === null) {
                $closeout->branch_id = Branch::defaultBranch()->id;
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
