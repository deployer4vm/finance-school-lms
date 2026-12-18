<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Rules\StrongPasswordRule;

uses(RefreshDatabase::class);

function strongPasswordFails(array $data, string $field = 'password'): bool
{
    return Validator::make($data, [$field => [new StrongPasswordRule]])->fails();
}

test('base complexity is enforced regardless of stronger_validation', function () {
    config(['synapps.auth.password.stronger_validation' => false]);

    expect(strongPasswordFails(['password' => 'short']))->toBeTrue()
        ->and(strongPasswordFails(['password' => 'alllowercase1!']))->toBeTrue()
        ->and(strongPasswordFails(['password' => 'NoNumbersHere!']))->toBeTrue()
        ->and(strongPasswordFails(['password' => 'NoSymbols123']))->toBeTrue()
        ->and(strongPasswordFails(['password' => 'ValidPass123!']))->toBeFalse();
});

test('stronger_validation false skips field and common word checks', function () {
    config([
        'synapps.auth.password.stronger_validation' => false,
        'synapps.auth.password.check_fields' => ['name'],
    ]);

    expect(strongPasswordFails([
        'name' => 'Jonathan',
        'password' => 'Jonathan123!',
    ]))->toBeFalse();

    expect(strongPasswordFails(['password' => 'Qwerty123!']))->toBeFalse();
});

test('stronger_validation rejects password containing a configured field value from payload', function () {
    config([
        'synapps.auth.password.stronger_validation' => true,
        'synapps.auth.password.check_fields' => ['name'],
    ]);

    expect(strongPasswordFails([
        'name' => 'Jonathan',
        'password' => 'Jonathan123!',
    ]))->toBeTrue();

    expect(strongPasswordFails([
        'name' => 'Jonathan',
        'password' => 'Unrelated123!',
    ]))->toBeFalse();
});

test('stronger_validation falls back to the authenticated user when field is absent from payload', function () {
    config([
        'synapps.auth.password.stronger_validation' => true,
        'synapps.auth.password.check_fields' => ['name', 'email'],
    ]);

    $user = User::factory()->create(['name' => 'Alexandra']);
    Auth::login($user);

    expect(strongPasswordFails(['password' => 'Alexandra123!']))->toBeTrue();

    Auth::logout();
});

test('stronger_validation rejects passwords containing a common word', function () {
    config([
        'synapps.auth.password.stronger_validation' => true,
        'synapps.auth.password.check_fields' => [],
        'synapps.auth.password.common_words' => ['qwerty', 'password'],
    ]);

    expect(strongPasswordFails(['password' => 'Qwerty123!']))->toBeTrue();
    expect(strongPasswordFails(['password' => 'MyPassword123!']))->toBeTrue();
    expect(strongPasswordFails(['password' => 'Unrelated123!']))->toBeFalse();
});

test('tokens shorter than the minimum length are not flagged', function () {
    config([
        'synapps.auth.password.stronger_validation' => true,
        'synapps.auth.password.check_fields' => ['name'],
    ]);

    expect(strongPasswordFails([
        'name' => 'Al',
        'password' => 'Alrighty123!',
    ]))->toBeFalse();
});

test('matching is case-insensitive', function () {
    config([
        'synapps.auth.password.stronger_validation' => true,
        'synapps.auth.password.check_fields' => [],
        'synapps.auth.password.common_words' => ['dragon'],
    ]);

    expect(strongPasswordFails(['password' => 'DRAGON123!']))->toBeTrue();
});

test('an email address is judged by its local part, not its domain', function () {
    config([
        'synapps.auth.password.stronger_validation' => true,
        'synapps.auth.password.check_fields' => ['email'],
        'synapps.auth.password.common_words' => [],
    ]);

    // The domain and the TLD must not become tokens: a user at any .test address could not use
    // a password containing "test", and "mail" or a company name would do the same on a real domain.
    expect(strongPasswordFails([
        'email' => 'jonathan@example.test',
        'password' => 'Example123!',
    ]))->toBeFalse();

    expect(strongPasswordFails([
        'email' => 'jonathan@example.test',
        'password' => 'Mytest123!',
    ]))->toBeFalse();

    // The local part is still a real protection.
    expect(strongPasswordFails([
        'email' => 'jonathan@example.test',
        'password' => 'Jonathan123!',
    ]))->toBeTrue();
});
