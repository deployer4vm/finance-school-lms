<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use VmEngine\SynAuth\Models\LoginAttempt;
use VmEngine\SynAuth\Models\User;

/**
 * @extends Factory<LoginAttempt>
 */
class LoginAttemptFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = LoginAttempt::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->safeEmail(),
            'user_id' => null,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'successful' => fake()->boolean(70), // 70% success rate
            'failure_reason' => null,
            'attempted_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }

    /**
     * Indicate a successful login attempt.
     */
    public function successful(): static
    {
        return $this->state(fn (array $attributes) => [
            'successful' => true,
            'failure_reason' => null,
            'user_id' => User::factory(),
        ]);
    }

    /**
     * Indicate a failed login attempt.
     */
    public function failed(string $reason = 'Invalid credentials'): static
    {
        return $this->state(fn (array $attributes) => [
            'successful' => false,
            'failure_reason' => $reason,
        ]);
    }

    /**
     * Set specific email.
     */
    public function forEmail(string $email): static
    {
        return $this->state(fn (array $attributes) => [
            'email' => $email,
        ]);
    }

    /**
     * Set specific user.
     */
    public function forUser(int $userId): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $userId,
        ]);
    }

    /**
     * Set specific IP address.
     */
    public function fromIp(string $ipAddress): static
    {
        return $this->state(fn (array $attributes) => [
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * Set recent attempt time.
     */
    public function recent(int $minutesAgo = 5): static
    {
        return $this->state(fn (array $attributes) => [
            'attempted_at' => now()->subMinutes($minutesAgo),
        ]);
    }
}
