<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\AuthService;

uses(RefreshDatabase::class);

test('logActivity stores before/after as metadata when provided', function () {
    $user = User::factory()->create();
    $service = app(AuthService::class);

    $service->logActivity(
        $user->id,
        'user.updated',
        'Updated user: Test',
        'auth.users',
        before: ['name' => 'Old'],
        after: ['name' => 'New'],
    );

    $activity = UserActivity::where('user_id', $user->id)->where('action', 'user.updated')->first();

    expect($activity->metadata)->toBe(['before' => ['name' => 'Old'], 'after' => ['name' => 'New']]);
});

test('logActivity leaves metadata null when before/after are not provided', function () {
    $user = User::factory()->create();
    $service = app(AuthService::class);

    $service->logActivity($user->id, 'login', 'Logged in');

    $activity = UserActivity::where('user_id', $user->id)->where('action', 'login')->first();

    expect($activity->metadata)->toBeNull();
});
