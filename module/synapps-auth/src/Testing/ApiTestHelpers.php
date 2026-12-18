<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Testing;

use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\User;

/**
 * Test helpers for API authentication flows.
 *
 * Lives under the package's regular PSR-4 autoload (not tests/) so it is
 * available to consuming applications' tests — Pest does not auto-load a
 * path-repo package's own tests/Pest.php when its tests run through the
 * consuming project's Pest runner, and Composer does not load a dependency's
 * autoload-dev either.
 */
class ApiTestHelpers
{
    /**
     * Create an API User with a TYPE_CLIENT token for use in login gate tests.
     * Call this in beforeEach of any test that calls POST /api/auth/login.
     *
     * @return string The plain-text client token value for use as X-App-Token header
     */
    public static function makeClientToken(): string
    {
        $apiUser = User::factory()->create([
            'is_api_user' => true,
            'email_verified_at' => now(),
            'two_factor_enabled' => false,
        ]);

        $newToken = $apiUser->createToken('test-client-token');
        $plain = $newToken->plainTextToken;

        $newToken->accessToken->update([
            'type' => ApiToken::TYPE_CLIENT,
            'expires_at' => null,
            'allowed_ips' => null,
        ]);

        return $plain;
    }
}
