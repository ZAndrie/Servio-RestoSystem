<?php

namespace App\Http\Requests\Table;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('table_number')) {
            $this->merge([
                'table_number' => preg_replace('/\s+/', ' ', trim((string) $this->input('table_number'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'table_number' => ['required', 'string', 'min:1', 'max:10', Rule::unique('tables', 'table_number')],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'table_number.unique' => 'That table label already exists on the floor plan.',
            'table_number.max' => 'Table label must be 10 characters or fewer.',
        ];
    }
}
