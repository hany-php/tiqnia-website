<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AdminPermission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state (active super-admin for test convenience).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'is_super_admin' => true,
            'permissions' => [],
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Non-super-admin active user with only the explicitly granted permissions.
     *
     * @param  list<AdminPermission|string>  $permissions
     */
    public function withPermissions(array $permissions): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => true,
            'is_super_admin' => false,
            'permissions' => AdminPermission::sanitize($permissions),
        ]);
    }

    /**
     * Active staff user with zero granted permissions.
     */
    public function withoutPermissions(): static
    {
        return $this->withPermissions([]);
    }

    /**
     * Deactivated account blocked from accessing /admin and all policies.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
