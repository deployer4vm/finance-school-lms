<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use VmEngine\SynAuth\Models\User;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'username' => str_replace('.', '_', fake()->unique()->userName()),
            'avatar' => null, // Will use default avatar based on name
            'email_verified_at' => now(),
            'password' => $this->hashedPassword(),
            'remember_token' => Str::random(10),
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_verified_at' => null,
            'totp_secret' => null,
            'totp_enabled' => false,
            'totp_activated_at' => null,
            'totp_backup_codes' => null,
            'totp_backup_codes_used' => null,
            'blocked_until' => null,
            'failed_login_attempts' => 0,
            'last_failed_login_at' => null,
        ];
    }

    /**
     * Get the hashed password for the factory.
     */
    protected function hashedPassword(): string
    {
        return static::$password ??= bcrypt('password');
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user has two-factor authentication enabled.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_enabled' => true,
            'two_factor_secret' => Str::random(32),
            'two_factor_verified_at' => now(),
        ]);
    }

    /**
     * Indicate that the user has TOTP authentication enabled.
     */
    public function withTotp(): static
    {
        return $this->state(fn (array $attributes) => [
            'totp_enabled' => true,
            'totp_secret' => Str::random(32),
            'totp_activated_at' => now(),
            'totp_backup_codes' => json_encode([
                Str::random(10),
                Str::random(10),
                Str::random(10),
                Str::random(10),
                Str::random(10),
            ]),
            'totp_backup_codes_used' => json_encode([]),
        ]);
    }

    /**
     * Indicate that the user is currently blocked.
     */
    public function blocked(int $minutes = 30): static
    {
        return $this->state(fn (array $attributes) => [
            'blocked_until' => now()->addMinutes($minutes),
            'failed_login_attempts' => 5,
            'last_failed_login_at' => now(),
        ]);
    }

    /**
     * Indicate that the user has failed login attempts.
     */
    public function withFailedAttempts(int $count = 3): static
    {
        return $this->state(fn (array $attributes) => [
            'failed_login_attempts' => $count,
            'last_failed_login_at' => now()->subMinutes(5),
        ]);
    }
}
