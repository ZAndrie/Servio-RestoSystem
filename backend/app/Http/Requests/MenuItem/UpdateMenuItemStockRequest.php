<?php

namespace App\Http\Requests\MenuItem;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuItemStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'daily_stock' => ['present', 'nullable', 'integer', 'min:0', 'max:9999'],
            'default_daily_stock' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:9999'],
            'low_stock_threshold' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'is_available' => ['sometimes', 'boolean'],
            'price_override' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
        ];
    }
}
