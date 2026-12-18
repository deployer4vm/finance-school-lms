<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use RuntimeException;
use Throwable;

/**
 * Any passkey registration or sign-in check that did not pass.
 *
 * The message is the technical reason (for the debug log only, never shown to users);
 * $userId is set when the failing credential belongs to a known user.
 */
final class PasskeyVerificationFailed extends RuntimeException
{
    public function __construct(string $reason, public readonly ?int $userId = null, ?Throwable $previous = null)
    {
        parent::__construct($reason, 0, $previous);
    }
}
