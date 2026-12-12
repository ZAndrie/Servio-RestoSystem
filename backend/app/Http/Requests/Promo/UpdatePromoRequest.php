<?php

namespace App\Http\Requests\Promo;

use App\Models\Promo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePromoRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'discount_type' => ['sometimes', 'required', Rule::in([Promo::TYPE_PERCENT, Promo::TYPE_FIXED])],
            'value' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:999999.99'],
            'min_order_amount' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:999999.99'],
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

                /** @var Promo|null $promo */
                $promo = $this->route('promo');
                $type = $this->input('discount_type', $promo?->discount_type);
                $val = $this->input('value', $promo?->value);

                if ($type === Promo::TYPE_PERCENT && (float) $val > 100) {
                    $validator->errors()->add('value', 'Percentage promo cannot exceed 100%.');
                }
            },
        ];
    }
}
