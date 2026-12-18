<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use VmEngine\SynAuth\Models\ApiDevice;
use VmEngine\SynAuth\Models\User;

/**
 * @extends Factory<ApiDevice>
 */
class ApiDeviceFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = ApiDevice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $platforms = ['iOS', 'Android', 'Web', 'Desktop'];
        $platform = fake()->randomElement($platforms);

        return [
            'user_id' => User::factory(),
            'device_id' => Str::random(64),
            'device_name' => $this->generateDeviceName($platform),
            'device_type' => $this->getDeviceType($platform),
            'platform' => $platform,
            'os_version' => $this->getOsVersion($platform),
            'app_version' => fake()->numerify('1.#.#'),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'last_active_at' => now(),
            'is_trusted' => false,
        ];
    }

    /**
     * Generate a realistic device name based on platform.
     */
    protected function generateDeviceName(string $platform): string
    {
        return match ($platform) {
            'iOS' => fake()->randomElement(['iPhone 15 Pro', 'iPhone 14', 'iPad Pro', 'iPhone 13']),
            'Android' => fake()->randomElement(['Samsung Galaxy S24', 'Pixel 8', 'OnePlus 11', 'Xiaomi 13']),
            'Web' => fake()->randomElement(['Chrome on Windows', 'Safari on Mac', 'Firefox on Linux']),
            'Desktop' => fake()->randomElement(['Windows PC', 'MacBook Pro', 'Linux Desktop']),
            default => 'Unknown Device',
        };
    }

    /**
     * Get device type based on platform.
     */
    protected function getDeviceType(string $platform): string
    {
        return match ($platform) {
            'iOS', 'Android' => fake()->randomElement(['phone', 'tablet']),
            'Web' => 'browser',
            'Desktop' => 'desktop',
            default => 'unknown',
        };
    }

    /**
     * Get OS version based on platform.
     */
    protected function getOsVersion(string $platform): string
    {
        return match ($platform) {
            'iOS' => fake()->randomElement(['17.2', '17.1', '16.7', '16.6']),
            'Android' => fake()->randomElement(['14', '13', '12', '11']),
            'Web' => fake()->randomElement(['Windows 11', 'macOS 14', 'Ubuntu 22.04']),
            'Desktop' => fake()->randomElement(['Windows 11', 'macOS 14', 'Linux']),
            default => 'Unknown',
        };
    }

    /**
     * Indicate that the device is an iOS device.
     */
    public function ios(): static
    {
        return $this->state(fn (array $attributes) => [
            'platform' => 'iOS',
            'device_name' => fake()->randomElement(['iPhone 15 Pro', 'iPhone 14', 'iPad Pro']),
            'device_type' => fake()->randomElement(['phone', 'tablet']),
            'os_version' => fake()->randomElement(['17.2', '17.1', '16.7']),
        ]);
    }

    /**
     * Indicate that the device is an Android device.
     */
    public function android(): static
    {
        return $this->state(fn (array $attributes) => [
            'platform' => 'Android',
            'device_name' => fake()->randomElement(['Samsung Galaxy S24', 'Pixel 8', 'OnePlus 11']),
            'device_type' => fake()->randomElement(['phone', 'tablet']),
            'os_version' => fake()->randomElement(['14', '13', '12']),
        ]);
    }

    /**
     * Indicate that the device is trusted.
     */
    public function trusted(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_trusted' => true,
        ]);
    }

    /**
     * Indicate that the device was recently active.
     */
    public function recentlyActive(): static
    {
        return $this->state(fn (array $attributes) => [
            'last_active_at' => now()->subMinutes(fake()->numberBetween(1, 30)),
        ]);
    }

    /**
     * Indicate that the device is inactive.
     */
    public function inactive(int $days = 30): static
    {
        return $this->state(fn (array $attributes) => [
            'last_active_at' => now()->subDays($days),
        ]);
    }

    /**
     * Associate the device with a specific user.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Set a specific device ID.
     */
    public function withDeviceId(string $deviceId): static
    {
        return $this->state(fn (array $attributes) => [
            'device_id' => $deviceId,
        ]);
    }
}
