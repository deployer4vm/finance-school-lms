<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Contracts;

/**
 * Contract for enums that resolve `login_attempts.failure_reason` values into
 * a display label and badge color. The concrete enum class is configurable via
 * `synapps.auth.login_failure_reason_enum`, allowing other modules (e.g. LDAP)
 * to supply their own superset of reasons without synapps-auth depending on them.
 */
interface LoginFailureReasonEnum extends \BackedEnum
{
    public function label(): string;

    public function color(): string;
}
