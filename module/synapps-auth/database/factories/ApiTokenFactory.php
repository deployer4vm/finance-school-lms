<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\User;

/**
 * @extends Factory<ApiToken>
 */
class ApiTokenFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = ApiToken::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $plainTextToken = Str::random(64);
        $hashedToken = hash('sha256', $plainTextToken);

        return [
            'tokenable_type' => User::class,
            'tokenable_id' => User::factory(),
            'name' => fake()->words(2, true),
            'token' => $hashedToken,
            'type' => ApiToken::TYPE_ACCESS,
            'abilities' => null,
            'device_id' => null,
            'last_used_at' => null,
            'expires_at' => now()->addHours(24),
        ];
    }

    /**
     * Indicate that this is an access token.
     */
    public function access(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ApiToken::TYPE_ACCESS,
            'expires_at' => now()->addHours(config('synapps.auth.api.tokens.access_token_lifetime', 24)),
        ]);
    }

    /**
     * Indicate that this is a refresh token.
     */
    public function refresh(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ApiToken::TYPE_REFRESH,
            'expires_at' => now()->addDays(config('synapps.auth.api.tokens.refresh_token_lifetime', 30)),
        ]);
    }

    /**
     * Indicate that this is a temporary token (for 2FA).
     */
    public function temporary(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ApiToken::TYPE_TEMPORARY,
            'expires_at' => now()->addMinutes(config('synapps.auth.api.tokens.temp_token_lifetime', 10)),
        ]);
    }

    /**
     * Indicate that the token is expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'expires_at' => now()->subHour(),
        ]);
    }

    /**
     * Indicate that the token was recently used.
     */
    public function used(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_used_at' => now()->subMinutes(5),
        ]);
    }

    /**
     * Associate the token with a specific device.
     */
    public function forDevice(string $deviceId): static
    {
        return $this->state(fn (array $attributes) => [
            'device_id' => $deviceId,
        ]);
    }

    /**
     * Associate the token with a specific user.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
        ]);
    }

    /**
     * Indicate that the token is a permanent (non-expiring) API user token.
     */
    public function permanent(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => ApiToken::TYPE_PERMANENT,
            'expires_at' => null,
        ]);
    }
}
