<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use ParagonIE\ConstantTime\Base64UrlSafe;
use VmEngine\SynAuth\Models\Passkey;
use VmEngine\SynAuth\Models\User;

/**
 * Passkey rows for list/rename/remove tests. The data column holds only transports;
 * use VmEngine\SynAuth\Testing\SoftwareAuthenticator when real crypto is needed.
 *
 * @extends Factory<Passkey>
 */
class PasskeyFactory extends Factory
{
    /** @var class-string<Passkey> */
    protected $model = Passkey::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => 'Passkey '.fake()->unique()->numberBetween(1, 9999),
            'credential_id' => Base64UrlSafe::encodeUnpadded(random_bytes(16)),
            'data' => (string) json_encode(['transports' => ['internal']]),
            'last_used_at' => null,
        ];
    }
}
