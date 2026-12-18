<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use ParagonIE\ConstantTime\Base64UrlSafe;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\PasskeyService;
use VmEngine\SynAuth\Services\PasskeyVerificationFailed;
use VmEngine\SynAuth\Testing\SoftwareAuthenticator;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('app.url', 'https://auth.test');
    Config::set('synapps.auth.features.passkeys', true);
    Config::set('synapps.auth.passkeys.rp_id', null);

    $this->service = app(PasskeyService::class);
    $this->authenticator = SoftwareAuthenticator::for($this->service);
    $this->user = User::factory()->create();
});

test('the relying party comes from app.url unless rp_id is configured', function () {
    expect($this->service->relyingPartyId())->toBe('auth.test')
        ->and($this->service->origin())->toBe('https://auth.test');

    Config::set('app.url', 'http://auth.test:8080');
    Config::set('synapps.auth.passkeys.rp_id', 'example.test');

    expect($this->service->relyingPartyId())->toBe('example.test')
        ->and($this->service->origin())->toBe('http://auth.test:8080');
});

test('registers a passkey from a valid response', function () {
    $passkey = $this->authenticator->enrol($this->service, $this->user);

    expect($passkey->user_id)->toBe($this->user->id)
        ->and($passkey->name)->toBe('Passkey 1')
        ->and($passkey->credential_id)->toBe(Base64UrlSafe::encodeUnpadded($this->authenticator->credentialId))
        ->and($passkey->transports())->toBe(['internal']);
});

test('registration options require user verification, a discoverable key, and exclude existing passkeys', function () {
    $existing = $this->authenticator->enrol($this->service, $this->user);

    $options = json_decode($this->service->registrationOptions($this->user), true);

    expect($options['authenticatorSelection']['userVerification'])->toBe('required')
        ->and($options['authenticatorSelection']['residentKey'])->toBe('required')
        ->and($options['attestation'])->toBe('none')
        ->and($options['user']['id'])->toBe(Base64UrlSafe::encodeUnpadded(PasskeyService::userHandle($this->user)))
        ->and(array_column($options['excludeCredentials'], 'id'))->toBe([$existing->credential_id]);
});

test('rejects a registration response without user verification', function () {
    $response = $this->authenticator->register($this->service->registrationOptions($this->user), userVerified: false);

    $this->service->verifyRegistration($this->user, $response);
})->throws(PasskeyVerificationFailed::class);

test('rejects a registration response from another origin', function () {
    $response = $this->authenticator->register($this->service->registrationOptions($this->user), origin: 'https://evil.test');

    $this->service->verifyRegistration($this->user, $response);
})->throws(PasskeyVerificationFailed::class);

test('a registration challenge works only once', function () {
    $response = $this->authenticator->register($this->service->registrationOptions($this->user));
    $this->service->verifyRegistration($this->user, $response);

    $this->service->verifyRegistration($this->user, $response);
})->throws(PasskeyVerificationFailed::class);

test('registration options issued to one user cannot be used by another', function () {
    $response = $this->authenticator->register($this->service->registrationOptions($this->user));

    $this->service->verifyRegistration(User::factory()->create(), $response);
})->throws(PasskeyVerificationFailed::class);

test('signs in with a registered passkey and stores the new counter and last use', function () {
    $this->authenticator->enrol($this->service, $this->user);

    $passkey = $this->service->verifyLogin($this->authenticator->login($this->service->loginOptions(), $this->user));

    expect($passkey->user_id)->toBe($this->user->id)
        ->and($passkey->last_used_at)->not->toBeNull()
        ->and(json_decode($passkey->fresh()->data, true)['counter'])->toBe(1);
});

test('sign-in options require user verification and allow any discoverable passkey', function () {
    $options = json_decode($this->service->loginOptions(), true);

    expect($options['userVerification'])->toBe('required')
        ->and($options['rpId'])->toBe('auth.test')
        ->and($options['allowCredentials'])->toBe([]);
});

test('rejects an unknown passkey', function () {
    $this->service->verifyLogin($this->authenticator->login($this->service->loginOptions(), $this->user));
})->throws(PasskeyVerificationFailed::class);

test('rejects a sign-in without user verification and reports the user', function () {
    $this->authenticator->enrol($this->service, $this->user);
    $response = $this->authenticator->login($this->service->loginOptions(), $this->user, userVerified: false);

    try {
        $this->service->verifyLogin($response);
        $this->fail('Expected PasskeyVerificationFailed');
    } catch (PasskeyVerificationFailed $exception) {
        expect($exception->userId)->toBe($this->user->id);
    }
});

test('rejects a sign-in with a bad signature', function () {
    $this->authenticator->enrol($this->service, $this->user);

    $this->service->verifyLogin($this->authenticator->login($this->service->loginOptions(), $this->user, validSignature: false));
})->throws(PasskeyVerificationFailed::class);

test('rejects a sign-in from another origin', function () {
    $this->authenticator->enrol($this->service, $this->user);

    $this->service->verifyLogin($this->authenticator->login($this->service->loginOptions(), $this->user, origin: 'https://evil.test'));
})->throws(PasskeyVerificationFailed::class);

test('a sign-in challenge works only once', function () {
    $this->authenticator->enrol($this->service, $this->user);
    $options = $this->service->loginOptions();
    $this->service->verifyLogin($this->authenticator->login($options, $this->user));

    $this->service->verifyLogin($this->authenticator->login($options, $this->user));
})->throws(PasskeyVerificationFailed::class);

test('a sign-in challenge expires after five minutes', function () {
    $this->authenticator->enrol($this->service, $this->user);
    $options = $this->service->loginOptions();

    $this->travel(6)->minutes();

    $this->service->verifyLogin($this->authenticator->login($options, $this->user));
})->throws(PasskeyVerificationFailed::class);

test('rejects a passkey whose user was deleted', function () {
    $this->authenticator->enrol($this->service, $this->user);
    $this->user->delete();

    $this->service->verifyLogin($this->authenticator->login($this->service->loginOptions(), $this->user));
})->throws(PasskeyVerificationFailed::class);

test('rejects malformed and oversized responses', function (string $response) {
    $this->service->loginOptions();

    $this->service->verifyLogin($response);
})->with([
    'not json' => ['nope'],
    'wrong shape' => ['{"id":"x"}'],
    'oversized' => [str_repeat('a', 20000)],
])->throws(PasskeyVerificationFailed::class);
