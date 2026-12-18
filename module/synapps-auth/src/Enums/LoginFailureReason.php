<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Enums;

use VmEngine\SynAuth\Contracts\LoginFailureReasonEnum;

enum LoginFailureReason: string implements LoginFailureReasonEnum
{
    case UserNotFound = 'user_not_found';
    case InvalidPassword = 'invalid_password';
    case AccountBanned = 'account_banned';
    case AccountBlocked = 'account_blocked';
    case AccountInactive = 'account_inactive';
    case Invalid2faCode = 'invalid_2fa_code';
    case AccountBlockedAfterMaxAttempts = 'account_blocked_after_max_attempts';
    case PasswordChangeRequired = 'password_change_required';
    case IpBlocked = 'ip_blocked';
    case InvalidPasskey = 'invalid_passkey';

    public function label(): string
    {
        return __('synauth::login_attempts.reasons.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::UserNotFound, self::AccountInactive => 'gray',
            self::InvalidPassword, self::Invalid2faCode, self::PasswordChangeRequired, self::InvalidPasskey => 'yellow',
            self::AccountBanned, self::AccountBlocked, self::AccountBlockedAfterMaxAttempts, self::IpBlocked => 'red',
        };
    }
}
