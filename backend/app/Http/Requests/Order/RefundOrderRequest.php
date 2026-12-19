<?php

namespace App\Http\Requests\Order;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RefundOrderRequest extends FormRequest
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
            'payment_method' => ['required', 'string', Rule::in(Order::PAYMENT_METHODS)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'reference_no' => ['sometimes', 'nullable', 'string', 'max:100'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
