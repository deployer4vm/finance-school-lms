<?php

declare(strict_types=1);

use VmEngine\SynAuth\Models\UserActivity;

it('resolves dotted action and feature keys to their translated labels', function () {
    expect(UserActivity::label('actions', 'user.restored'))->toBe('User Restored')
        ->and(UserActivity::label('features', 'auth.users'))->toBe('Users');
});

it('falls back to the raw key when no label exists', function () {
    expect(UserActivity::label('actions', 'custom.thing_happened'))->toBe('custom.thing_happened');
});

it('returns an empty string for a null key', function () {
    expect(UserActivity::label('features', null))->toBe('');
});
