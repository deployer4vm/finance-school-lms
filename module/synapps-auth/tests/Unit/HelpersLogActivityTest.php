<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\ActivityLogBuilder;

uses(RefreshDatabase::class);

test('log_activity() returns a new ActivityLogBuilder', function () {
    expect(log_activity())->toBeInstanceOf(ActivityLogBuilder::class);
});

test('log_activity() chain writes a UserActivity row', function () {
    $user = User::factory()->create();
    Auth::login($user);

    log_activity()->module('user')->feature('feature')->action('action')->metaBefore(['a' => 1])->log();

    $activity = UserActivity::where('user_id', $user->id)->where('action', 'action')->first();

    expect($activity)->not->toBeNull();
    expect($activity->module)->toBe('user');
    expect($activity->feature)->toBe('feature');
    expect($activity->metadata)->toBe(['before' => ['a' => 1], 'after' => null]);
});
