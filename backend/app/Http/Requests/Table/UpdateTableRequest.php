<?php

namespace App\Http\Requests\Table;

use App\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTableRequest extends FormRequest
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
        $table = $this->route('table');
        $branchId = (int) ($table?->branch_id ?? Branch::defaultBranch()->id);

        return [
            'table_number' => [
                'sometimes',
                'required',
                'string',
                'min:1',
                'max:10',
                Rule::unique('tables', 'table_number')
                    ->where(fn ($q) => $q->where('branch_id', $branchId))
                    ->ignore($table),
            ],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:20'],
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
