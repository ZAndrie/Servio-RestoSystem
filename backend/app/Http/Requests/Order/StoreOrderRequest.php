<?php

namespace App\Http\Requests\Order;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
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
        $orderType = (string) $this->input('order_type', Order::TYPE_DINE_IN);
        $isDineIn = $orderType !== Order::TYPE_TAKEOUT;

        return [
            'branch_id' => ['sometimes', 'nullable', 'integer', 'exists:branches,id'],
            'order_type' => ['sometimes', 'string', Rule::in(Order::ORDER_TYPES)],
            'table_id' => [
                Rule::requiredIf($isDineIn),
                'nullable',
                'integer',
                'exists:tables,id',
            ],
            'customer_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'allow_occupied' => ['sometimes', 'boolean'],
            'discount_type' => ['sometimes', 'string', Rule::in(Order::DISCOUNT_TYPES)],
            'discount_amount' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_item_id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
