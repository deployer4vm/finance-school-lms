<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use VmEngine\SynAuth\Facades\SynAuthExtension;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;
use VmEngine\SynAuth\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    Schema::table('users', fn (Blueprint $table) => $table->string('ext_nickname', 20)->nullable());
    SynAuthExtension::registerField('ext_nickname', ['type' => 'string', 'length' => 20]);
    SynAuthExtension::registerValidation(UserForm::class, ['ext_nickname' => ['nullable', 'string', 'max:20']]);

    $role = Role::factory()->admin()->create();
    RolePermission::factory()->forModule('auth', 'users')->fullCrud()->create(['role_id' => $role->id]);
    $this->admin = User::factory()->create();
    $this->admin->roles()->attach($role);
    $this->role = $role;
});

it('loads, binds and saves an extension field on edit', function () {
    $target = User::factory()->create(['ext_nickname' => 'old']);
    $target->roles()->attach($this->role);

    Livewire::actingAs($this->admin)
        ->test(UserForm::class, ['userId' => $target->id])
        ->assertSet('extensionData.ext_nickname', 'old')
        ->set('extensionData.ext_nickname', 'newnick')
        ->call('save')
        ->assertHasNoErrors();

    expect($target->fresh()->ext_nickname)->toBe('newnick');
});

it('validates extension fields under extensionData', function () {
    $target = User::factory()->create();
    $target->roles()->attach($this->role);

    Livewire::actingAs($this->admin)
        ->test(UserForm::class, ['userId' => $target->id])
        ->set('extensionData.ext_nickname', str_repeat('x', 30))
        ->call('save')
        ->assertHasErrors(['extensionData.ext_nickname' => 'max']);
});

it('saves an extension field on create', function () {
    Livewire::actingAs($this->admin)
        ->test(UserForm::class)
        ->set('name', 'Ext User')
        ->set('email', 'ext@example.com')
        ->set('username', 'extuser')
        ->set('password', 'Kestrel#Orbit92')
        ->set('password_confirmation', 'Kestrel#Orbit92')
        ->set('roles', [$this->role->id])
        ->set('extensionData.ext_nickname', 'fresh')
        ->call('save')
        ->assertHasNoErrors();

    expect(User::query()->where('email', 'ext@example.com')->value('ext_nickname'))->toBe('fresh');
});

it('saves an emptied extension field as null', function () {
    $target = User::factory()->create(['ext_nickname' => 'old']);
    $target->roles()->attach($this->role);

    Livewire::actingAs($this->admin)
        ->test(UserForm::class, ['userId' => $target->id])
        ->set('extensionData.ext_nickname', '')
        ->call('save')
        ->assertHasNoErrors();

    expect($target->fresh()->ext_nickname)->toBeNull();
});
