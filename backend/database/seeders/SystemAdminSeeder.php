<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class SystemAdminSeeder extends Seeder
{
    public function run(): void
    {
        $name = $this->cleanValue(config('servio.system_admin.name'));
        $email = $this->cleanValue(config('servio.system_admin.email'));
        $password = $this->cleanValue(config('servio.system_admin.password'));

        if ($email === null || $password === null || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $normalizedEmail = strtolower($email);

        User::query()->updateOrCreate(
            ['email' => $normalizedEmail],
            [
                'name' => $name ?? 'System Admin',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'is_owner' => true,
                'is_active' => true,
                'must_change_password' => false,
            ]
        );
    }

    private function cleanValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || (str_starts_with($trimmed, '<') && str_ends_with($trimmed, '>'))) {
            return null;
        }

        return $trimmed;
    }
}
