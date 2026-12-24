<?php

namespace App\Http\Requests\Setting;

use App\Models\StoreSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStoreSettingRequest extends FormRequest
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
            'restaurant_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'branch_address' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'tin' => ['nullable', 'string', 'max:60'],
            'receipt_footer' => ['required', 'string', 'max:200'],
            'vat_enabled' => ['required', 'boolean'],
            'service_charge_rate' => ['required', 'numeric', 'min:0', 'max:25'],
            'receipt_print_mode' => ['sometimes', 'string', Rule::in(StoreSetting::PRINT_MODES)],
            'auto_print_receipt' => ['sometimes', 'boolean'],
        ];
    }
}
