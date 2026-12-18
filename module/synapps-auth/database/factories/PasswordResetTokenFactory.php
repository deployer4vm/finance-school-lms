<?php

declare(strict_types=1);

namespace Database\Factories\VmEngine\SynAuth\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use VmEngine\SynAuth\Models\PasswordResetToken;
use VmEngine\SynAuth\Models\User;

/**
 * @extends Factory<PasswordResetToken>
 */
class PasswordResetTokenFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PasswordResetToken::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => User::factory(),
            'token' => Hash::make(Str::random(64)),
            'created_at' => now(),
        ];
    }

    /**
     * Indicate that the token is expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'created_at' => now()->subMinutes(config('auth.passwords.users.expire', 60) + 1),
        ]);
    }

    /**
     * Indicate that the token is for a specific user email.
     */
    public function forUser(User|string $user): static
    {
        $email = $user instanceof User ? $user->email : $user;

        return $this->state(fn (array $attributes) => [
            'email' => $email,
        ]);
    }

    /**
     * Indicate a specific token value (will be hashed).
     */
    public function withToken(string $token): static
    {
        return $this->state(fn (array $attributes) => [
            'token' => Hash::make($token),
        ]);
    }
}
