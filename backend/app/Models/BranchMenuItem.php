<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchMenuItem extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'branch_id',
        'menu_item_id',
        'price',
        'is_available',
        'daily_stock',
        'default_daily_stock',
        'low_stock_threshold',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'branch_id' => 'integer',
            'menu_item_id' => 'integer',
            'price' => 'decimal:2',
            'is_available' => 'boolean',
            'daily_stock' => 'integer',
            'default_daily_stock' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'menu_item_id');
    }
}
