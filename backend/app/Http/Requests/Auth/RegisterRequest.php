<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];
        if ($this->has('name')) {
            $merged['name'] = trim((string) $this->input('name'));
        }
        if ($this->has('email')) {
            $merged['email'] = strtolower(trim((string) $this->input('email')));
        }
        if ($this->has('role')) {
            $merged['role'] = strtolower(trim((string) $this->input('role')));
        }
        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:120', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6', 'max:255'],
            // Strictly scope public self-registration to Hostess, Cashier, or Kitchen roles.
            'role' => ['sometimes', 'string', Rule::in([User::ROLE_HOSTESS, User::ROLE_CASHIER, User::ROLE_KITCHEN])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.in' => 'New accounts can only register as Hostess, Cashier, or Kitchen staff.',
        ];
    }
}
