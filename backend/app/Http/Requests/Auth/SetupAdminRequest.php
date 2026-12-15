<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\HttpFoundation\Response;

class SetupAdminRequest extends FormRequest
{
    public const LOCKED_MESSAGE = 'System Admin setup is already complete. Please sign in or ask the Owner to create your account.';

    public function authorize(): bool
    {
        return ! User::query()->where('role', User::ROLE_ADMIN)->exists();
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            response()->json(['message' => self::LOCKED_MESSAGE], Response::HTTP_FORBIDDEN)
        );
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
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }
}
