<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;
use VmEngine\SynAuth\Services\ActivityLogBuilder;

uses(RefreshDatabase::class);

test('log() writes a UserActivity with all chained fields', function () {
    $user = User::factory()->create();
    Auth::login($user);

    (new ActivityLogBuilder)
        ->module('user')
        ->feature('profile')
        ->action('update')
        ->metaBefore(['name' => 'Old'])
        ->metaAfter(['name' => 'New'])
        ->log();

    $activity = UserActivity::where('user_id', $user->id)->where('action', 'update')->first();

    expect($activity)->not->toBeNull();
    expect($activity->module)->toBe('user');
    expect($activity->feature)->toBe('profile');
    expect($activity->metadata)->toBe(['before' => ['name' => 'Old'], 'after' => ['name' => 'New']]);
});

test('log() omits metadata when metaBefore/metaAfter are not set', function () {
    $user = User::factory()->create();
    Auth::login($user);

    (new ActivityLogBuilder)->module('user')->feature('profile')->action('view')->log();

    $activity = UserActivity::where('user_id', $user->id)->where('action', 'view')->first();

    expect($activity->metadata)->toBeNull();
});

test('log() auto-generates a description when none is set', function () {
    $user = User::factory()->create();
    Auth::login($user);

    (new ActivityLogBuilder)->module('user')->feature('profile')->action('update')->log();

    $activity = UserActivity::where('user_id', $user->id)->where('action', 'update')->first();

    expect($activity->description)->toBe("{$user->name} performed update on user.profile");
});

test('description() overrides the auto-generated description', function () {
    $user = User::factory()->create();
    Auth::login($user);

    (new ActivityLogBuilder)
        ->module('user')->feature('profile')->action('update')
        ->description('Custom description')
        ->log();

    $activity = UserActivity::where('user_id', $user->id)->where('action', 'update')->first();

    expect($activity->description)->toBe('Custom description');
});

test('user() overrides the default authenticated actor', function () {
    $actor = User::factory()->create();
    $other = User::factory()->create();
    Auth::login($actor);

    (new ActivityLogBuilder)->module('user')->feature('profile')->action('update')->user($other->id)->log();

    expect(UserActivity::where('action', 'update')->first()->user_id)->toBe($other->id);
});

test('module and feature fall back to auth/authentication when unset', function () {
    $user = User::factory()->create();
    Auth::login($user);

    (new ActivityLogBuilder)->action('login')->log();

    $activity = UserActivity::where('user_id', $user->id)->where('action', 'login')->first();

    expect($activity->module)->toBe('auth');
    expect($activity->feature)->toBe('authentication');
});

test('log() throws when action was never set', function () {
    (new ActivityLogBuilder)->module('user')->feature('profile')->log();
})->throws(RuntimeException::class, 'ActivityLogBuilder: action() must be set before log().');

test('log() writes a system entry with a null user when nobody is logged in', function () {
    (new ActivityLogBuilder)->module('system')->feature('cli')->action('sync')->log();

    $activity = UserActivity::where('action', 'sync')->first();

    expect($activity)->not->toBeNull();
    expect($activity->user_id)->toBeNull();
    expect($activity->description)->toBe('System performed sync on system.cli');
});
