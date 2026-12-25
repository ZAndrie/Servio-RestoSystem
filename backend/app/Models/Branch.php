<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'address',
        'contact_phone',
        'tin',
        'vat_enabled',
        'service_charge_rate',
        'receipt_footer',
        'is_active',
        'is_default',
        'last_stock_reset_date',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'last_stock_reset_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vat_enabled' => 'boolean',
            'service_charge_rate' => 'float',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'last_stock_reset_date' => 'date:Y-m-d',
        ];
    }

    public static function defaultBranch(): self
    {
        $existing = self::query()
            ->where('is_default', true)
            ->orderBy('id')
            ->first()
            ?? self::query()->orderBy('id')->first();

        if ($existing !== null) {
            return $existing;
        }

        $settings = StoreSetting::current();

        return self::query()->create([
            'name' => 'Main Branch',
            'code' => 'MAIN',
            'address' => $settings->branch_address,
            'contact_phone' => $settings->contact_phone,
            'tin' => $settings->tin,
            'vat_enabled' => (bool) $settings->vat_enabled,
            'service_charge_rate' => (float) $settings->service_charge_rate,
            'receipt_footer' => $settings->receipt_footer,
            'is_active' => true,
            'is_default' => true,
        ]);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'branch_id');
    }

    public function tables(): HasMany
    {
        return $this->hasMany(Table::class, 'branch_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'branch_id');
    }

    public function shiftCloseouts(): HasMany
    {
        return $this->hasMany(ShiftCloseout::class, 'branch_id');
    }

    public function menuOverrides(): HasMany
    {
        return $this->hasMany(BranchMenuItem::class, 'branch_id');
    }
}
