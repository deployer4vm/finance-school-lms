<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\Passkey;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

test('a passkey belongs to its user and is deleted with them', function () {
    $user = User::factory()->create();
    $passkey = Passkey::factory()->for($user)->create();

    expect($user->passkeys()->pluck('id')->all())->toBe([$passkey->id]);

    $user->forceDelete();

    expect(Passkey::query()->find($passkey->id))->toBeNull();
});

test('transports are read from the stored credential record', function () {
    $passkey = Passkey::factory()->create([
        'data' => json_encode(['transports' => ['internal', 'hybrid', 5]]),
    ]);

    expect($passkey->transports())->toBe(['internal', 'hybrid']);
});

test('the stored credential record is never serialized', function () {
    expect(Passkey::factory()->create()->toArray())->not->toHaveKey('data');
});
