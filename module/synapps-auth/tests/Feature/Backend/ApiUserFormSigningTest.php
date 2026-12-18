<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\Backend\ApiUserForm;
use VmEngine\SynAuth\Models\ApiToken;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Dev role (level 0, bypasses permission checks)
    $this->devRole = Role::factory()->create([
        'name' => 'Developer',
        'slug' => 'dev',
        'level' => 0,
    ]);

    // Admin role (level 5) with full CRUD on api_users
    $this->adminRole = Role::factory()
        ->has(RolePermission::factory()->forModule('auth', 'api_users')->fullCrud())
        ->create([
            'name' => 'Administrator',
            'slug' => 'admin',
            'level' => 5,
        ]);

    // Acting admin user
    $this->admin = User::factory()->create([
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'password' => Hash::make('password'),
        'status' => User::STATUS_ACTIVE,
    ]);
    $this->admin->roles()->attach($this->adminRole);

    // Target API user with a permanent token
    $this->apiUser = User::factory()->create([
        'name' => 'Service Account',
        'email' => 'svc@example.com',
        'password' => Hash::make('password'),
        'is_api_user' => true,
        'status' => User::STATUS_ACTIVE,
    ]);
    $this->apiUser->roles()->attach($this->adminRole);

    $this->apiToken = ApiToken::factory()
        ->forUser($this->apiUser)
        ->permanent()
        ->create([
            'name' => 'production-v1',
        ]);

    $this->actingAs($this->admin);
});

test('generateSigningSecret stores encrypted secret and exposes plaintext once via component state', function () {
    expect($this->apiToken->fresh()->hasSigningSecret())->toBeFalse();

    Livewire::test(ApiUserForm::class, ['userId' => $this->apiUser->id])
        ->call('generateSigningSecret', $this->apiToken->id)
        ->assertSet('generatedSigningSecretTokenId', $this->apiToken->id)
        ->assertDispatched('open-modal-signing-secret-display')
        ->tap(function ($component) {
            expect($component->get('generatedSigningSecret'))
                ->toBeString()
                ->and(strlen($component->get('generatedSigningSecret')))->toBe(64);
        });

    $fresh = $this->apiToken->fresh();
    expect($fresh->hasSigningSecret())->toBeTrue();
});

test('clearSigningSecret removes the secret and dispatches confirmation event', function () {
    $this->apiToken->generateSigningSecret();
    expect($this->apiToken->fresh()->hasSigningSecret())->toBeTrue();

    Livewire::test(ApiUserForm::class, ['userId' => $this->apiUser->id])
        ->call('clearSigningSecret', $this->apiToken->id)
        ->assertDispatched('synapse-confirmed');

    expect($this->apiToken->fresh()->hasSigningSecret())->toBeFalse();
});

test('rotateSigningSecret replaces the existing secret with a new one', function () {
    $original = $this->apiToken->generateSigningSecret();
    expect($this->apiToken->fresh()->hasSigningSecret())->toBeTrue();

    $component = Livewire::test(ApiUserForm::class, ['userId' => $this->apiUser->id])
        ->call('rotateSigningSecret', $this->apiToken->id)
        ->assertDispatched('synapse-confirmed')
        ->assertDispatched('open-modal-signing-secret-display');

    $newSecret = $component->get('generatedSigningSecret');

    expect($newSecret)
        ->toBeString()
        ->and(strlen($newSecret))->toBe(64)
        ->and($newSecret)->not->toBe($original);

    expect($this->apiToken->fresh()->signing_secret)->toBe($newSecret);
});

test('generated token and signing secret modals use the CSP-safe copy button', function () {
    Livewire::test(ApiUserForm::class, ['userId' => $this->apiUser->id])
        ->set('generatedToken', 'plain-token-value')
        ->set('generatedSigningSecret', 'plain-signing-secret')
        ->assertSeeHtml('x-data="synapseCopyButton(&quot;plain-token-value&quot;')
        ->assertSeeHtml('x-data="synapseCopyButton(&quot;plain-signing-secret&quot;')
        ->assertDontSeeHtml('navigator.clipboard');
});
