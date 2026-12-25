<?php

namespace App\Http\Requests\Branch;

use App\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(preg_replace('/\s+/', '-', trim((string) $this->input('code'))))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Branch|null $branch */
        $branch = $this->route('branch');

        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:120'],
            'code' => [
                'sometimes',
                'required',
                'string',
                'min:2',
                'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('branches', 'code')->ignore($branch?->id),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'tin' => ['nullable', 'string', 'max:60'],
            'vat_enabled' => ['sometimes', 'boolean'],
            'service_charge_rate' => ['sometimes', 'numeric', 'min:0', 'max:25'],
            'receipt_footer' => ['nullable', 'string', 'max:200'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'That branch code is already in use.',
            'code.regex' => 'Branch code may only contain letters, numbers, hyphens, or underscores.',
        ];
    }
}
