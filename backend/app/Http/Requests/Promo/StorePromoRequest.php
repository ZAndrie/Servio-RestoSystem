<?php

namespace App\Http\Requests\Promo;

use App\Models\Promo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePromoRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'discount_type' => ['required', Rule::in([Promo::TYPE_PERCENT, Promo::TYPE_FIXED])],
            'value' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->input('discount_type') === Promo::TYPE_PERCENT && (float) $this->input('value') > 100) {
                    $validator->errors()->add('value', 'Percentage promo cannot exceed 100%.');
                }
            },
        ];
    }
}
