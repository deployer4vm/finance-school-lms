<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

uses(RefreshDatabase::class);

test('metadata is stored encrypted at rest and decrypts transparently through the model', function () {
    $user = User::factory()->create();

    $activity = UserActivity::create([
        'user_id' => $user->id,
        'action' => 'user.updated',
        'module' => 'auth',
        'feature' => 'auth.users',
        'description' => 'Updated user: Test',
        'metadata' => ['before' => ['name' => 'Old'], 'after' => ['name' => 'New']],
    ]);

    $rawColumn = DB::table('user_activities')->where('id', $activity->id)->value('metadata');

    expect($rawColumn)->not->toContain('Old');
    expect($rawColumn)->not->toContain('New');
    expect(json_decode($rawColumn, true))->toBeNull(); // not valid JSON — it's ciphertext

    $fresh = UserActivity::find($activity->id);
    expect($fresh->metadata)->toBe(['before' => ['name' => 'Old'], 'after' => ['name' => 'New']]);
});

test('snapshot() includes a belongsTo relation', function () {
    $parentRole = Role::factory()->create(['name' => 'Parent Role']);
    $role = Role::factory()->create(['name' => 'Child Role', 'based_on_id' => $parentRole->id]);

    $snapshot = UserActivity::snapshot($role, ['basedOn']);

    expect($snapshot)->toHaveKey('id', $role->id);
    expect($snapshot['based_on']['id'])->toBe($parentRole->id);
    expect($snapshot['based_on']['name'])->toBe('Parent Role');
});

test('snapshot() rejects a hasMany/belongsToMany relation name', function () {
    $user = User::factory()->create();

    expect(fn () => UserActivity::snapshot($user, ['roles']))
        ->toThrow(InvalidArgumentException::class);
});
