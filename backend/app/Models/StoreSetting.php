<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    protected $fillable = [
        'restaurant_name',
        'tagline',
        'branch_address',
        'contact_phone',
        'tin',
        'receipt_footer',
        'vat_enabled',
        'service_charge_rate',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vat_enabled' => 'boolean',
            'service_charge_rate' => 'float',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate(
            ['id' => 1],
            [
                'restaurant_name' => 'Servio Kitchen',
                'tagline' => 'Home-Style Filipino Dining',
                'branch_address' => null,
                'contact_phone' => null,
                'tin' => null,
                'receipt_footer' => 'Salamat po! Thank you for dining with us.',
                'vat_enabled' => true,
                'service_charge_rate' => 0.00,
            ]
        );
    }
}
