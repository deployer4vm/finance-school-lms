<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use VmEngine\SynAuth\Models\Api2faSession;
use VmEngine\SynAuth\Models\User;

/**
 * @extends Factory<Api2faSession>
 */
class Api2faSessionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = Api2faSession::class;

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
            'user_id' => User::factory(),
            'temp_token' => $hashedToken,
            'otp_code' => (string) random_int(100000, 999999),
            'otp_expires_at' => now()->addMinutes(config('synapps.auth.security.otp_expiry_minutes', 10)),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'device_name' => fake()->words(2, true),
            'device_id' => Str::random(64),
            'created_at' => now(),
        ];
    }

    /**
     * Indicate that the OTP is expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'otp_expires_at' => now()->subMinutes(5),
        ]);
    }

    /**
     * Set a specific OTP code.
     */
    public function withOtp(string $otpCode): static
    {
        return $this->state(fn (array $attributes) => [
            'otp_code' => Hash::make($otpCode),
        ]);
    }

    /**
     * Associate the session with a specific user.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Set a specific temporary token (hashed).
     */
    public function withTempToken(string $plainTextToken): static
    {
        return $this->state(fn (array $attributes) => [
            'temp_token' => hash('sha256', $plainTextToken),
        ]);
    }

    /**
     * Set specific device information.
     */
    public function withDeviceInfo(array $deviceInfo): static
    {
        return $this->state(fn (array $attributes) => [
            'device_name' => $deviceInfo['device_name'] ?? $attributes['device_name'],
            'device_id' => $deviceInfo['device_id'] ?? $attributes['device_id'],
            'ip_address' => $deviceInfo['ip_address'] ?? $attributes['ip_address'],
            'user_agent' => $deviceInfo['user_agent'] ?? $attributes['user_agent'],
        ]);
    }
}
