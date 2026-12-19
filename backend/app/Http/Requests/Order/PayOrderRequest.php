<?php

namespace App\Http\Requests\Order;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PayOrderRequest extends FormRequest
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
        $isSplit = is_array($this->input('payments'));

        if ($isSplit) {
            return [
                'payments' => ['required', 'array', 'min:1', 'max:10'],
                'payments.*.payment_method' => ['required', 'string', Rule::in(Order::PAYMENT_METHODS)],
                'payments.*.amount_paid' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
                'payments.*.reference_no' => ['sometimes', 'nullable', 'string', 'max:100'],
                'payments.*.notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            ];
        }

        return [
            'payment_method' => ['required', 'string', Rule::in(Order::PAYMENT_METHODS)],
            'amount_paid' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'reference_no' => ['sometimes', 'nullable', 'string', 'max:100'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
