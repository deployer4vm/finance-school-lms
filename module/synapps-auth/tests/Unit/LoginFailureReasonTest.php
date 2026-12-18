<?php

declare(strict_types=1);

use VmEngine\SynAuth\Enums\LoginFailureReason;

it('has a non-empty label and color for every case', function () {
    foreach (LoginFailureReason::cases() as $case) {
        expect($case->label())->toBeString()->not->toBeEmpty();
        expect($case->color())->toBeString()->not->toBeEmpty();
    }
});

it('matches the exact strings written by AuthService::recordFailedAttempt', function () {
    expect(array_column(LoginFailureReason::cases(), 'value'))->toBe([
        'user_not_found',
        'invalid_password',
        'account_banned',
        'account_blocked',
        'account_inactive',
        'invalid_2fa_code',
        'account_blocked_after_max_attempts',
        'password_change_required',
        'ip_blocked',
        'invalid_passkey',
    ]);
});
