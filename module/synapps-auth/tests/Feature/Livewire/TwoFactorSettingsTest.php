<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use VmEngine\SynAuth\Livewire\TwoFactorSettings;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

test('the disable form shows no error styling until a submit fails', function () {
    $user = User::factory()->create(['two_factor_enabled' => true]);

    Livewire::actingAs($user)
        ->test(TwoFactorSettings::class)
        ->call('startDisable')
        ->assertSee('name="password"', false)
        ->assertDontSee('has-error', false)
        ->call('disable')
        ->assertHasErrors('password')
        ->assertSee('has-error', false);
});
