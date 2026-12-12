<?php

namespace App\Http\Requests\ShiftCloseout;

use Illuminate\Foundation\Http\FormRequest;

class StoreShiftCloseoutRequest extends FormRequest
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
            'shift_date' => ['nullable', 'date_format:Y-m-d'],
            'opening_float' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'actual_cash' => ['required', 'numeric', 'min:0', 'max:9999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
