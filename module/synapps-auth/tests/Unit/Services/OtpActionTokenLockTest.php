<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\OtpProtectionService;

uses(RefreshDatabase::class);

test('a consumed action token cannot be validated a second time', function () {
    $user = User::factory()->create();
    $service = app(OtpProtectionService::class);

    $token = $service->generateActionToken($user, 'delete-thing');

    $first = $service->validateActionToken($token, $user->id);
    $second = $service->validateActionToken($token, $user->id);

    expect($first)->not->toBeFalse();
    expect($second)->toBeFalse();
});

test('validateActionToken genuinely acquires a lock around the cache pull, not just calls Cache::pull directly', function () {
    $user = User::factory()->create();
    $service = app(OtpProtectionService::class);

    $token = $service->generateActionToken($user, 'delete-thing');
    $rawToken = Crypt::decryptString($token);
    $cacheKey = 'otp_action_token:'.hash('sha256', $rawToken);

    // Hold the *lock* validateActionToken() itself must acquire before it can
    // pull the cache entry — if the fix genuinely wraps Cache::pull() in
    // Cache::lock($cacheKey.':lock', ...), this external lock forces
    // validateActionToken() to wait, then time out, since we never release it.
    $externalLock = Cache::lock($cacheKey.':lock', 5);
    expect($externalLock->get())->toBeTrue(); // we now hold it

    try {
        $result = $service->validateActionToken($token, $user->id);

        // With the lock held externally for the whole call, validateActionToken()
        // must fail to acquire its own lock within its (short) wait window and
        // return false — proving the lock call is really in the code path.
        expect($result)->toBeFalse();
    } finally {
        $externalLock->release();
    }

    // Now that the external lock is released, a validation attempt should
    // succeed (the token was never actually pulled by the failed attempt above).
    $result2 = $service->validateActionToken($token, $user->id);
    expect($result2)->not->toBeFalse();
});
