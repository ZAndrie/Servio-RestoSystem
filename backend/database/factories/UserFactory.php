<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_HOSTESS,
            'is_owner' => false,
            'is_active' => true,
            'must_change_password' => false,
            'created_by' => null,
        ];
    }

    public function owner(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_ADMIN,
            'is_owner' => true,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => User::ROLE_ADMIN,
            'is_owner' => false,
        ]);
    }

    public function hostess(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_HOSTESS]);
    }

    public function cashier(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_CASHIER]);
    }

    public function kitchen(): static
    {
        return $this->state(fn () => ['role' => User::ROLE_KITCHEN]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn () => ['must_change_password' => true]);
    }
}
