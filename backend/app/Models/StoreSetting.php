<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreSetting extends Model
{
    public const PRINT_MODE_BROWSER = 'browser';

    public const PRINT_MODE_THERMAL = 'thermal';

    public const PRINT_MODES = [
        self::PRINT_MODE_BROWSER,
        self::PRINT_MODE_THERMAL,
    ];

    protected $fillable = [
        'restaurant_name',
        'tagline',
        'branch_address',
        'contact_phone',
        'tin',
        'receipt_footer',
        'vat_enabled',
        'service_charge_rate',
        'receipt_print_mode',
        'auto_print_receipt',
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
            'auto_print_receipt' => 'boolean',
            'last_stock_reset_date' => 'date:Y-m-d',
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
                'receipt_print_mode' => self::PRINT_MODE_BROWSER,
                'auto_print_receipt' => false,
            ]
        );
    }
}
