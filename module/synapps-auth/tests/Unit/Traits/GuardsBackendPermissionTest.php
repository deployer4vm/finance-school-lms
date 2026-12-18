<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Traits\GuardsBackendPermission;

uses(RefreshDatabase::class);

it('denies, dispatches a notify toast, and redirects to the dashboard when the permission is missing', function () {
    $componentClass = new class extends Component
    {
        use GuardsBackendPermission;

        public bool $granted = true;

        public function checkGuard(): void
        {
            $this->granted = $this->guardPermission('anything.at.all');
        }

        public function render(): string
        {
            return '<div></div>';
        }
    };

    $component = Livewire::test($componentClass::class)->call('checkGuard');

    expect($component->get('granted'))->toBeFalse();
    $component->assertRedirect(backend_route('home.dashboard'));
    $component->assertDispatched(
        'notify',
        variant: 'danger',
        title: __('synauth::auth.permission_denied_title'),
        message: __('synauth::auth.permission_denied'),
    );
});

it('returns true and does not redirect or dispatch a toast when the permission is granted', function () {
    $user = User::factory()->has(Role::factory()->dev())->create();

    $componentClass = new class extends Component
    {
        use GuardsBackendPermission;

        public bool $granted = false;

        public function checkGuard(): void
        {
            $this->granted = $this->guardPermission('anything.at.all');
        }

        public function render(): string
        {
            return '<div></div>';
        }
    };

    $component = Livewire::actingAs($user)
        ->test($componentClass::class)
        ->call('checkGuard');

    expect($component->get('granted'))->toBeTrue();
    $component->assertNotDispatched('notify');
    $component->assertNoRedirect();
});

it('guardAction denies with a notify toast but does NOT redirect when the permission is missing', function () {
    $componentClass = new class extends Component
    {
        use GuardsBackendPermission;

        public bool $granted = true;

        public function checkGuard(): void
        {
            $this->granted = $this->guardAction('anything.at.all');
        }

        public function render(): string
        {
            return '<div></div>';
        }
    };

    $component = Livewire::test($componentClass::class)->call('checkGuard');

    expect($component->get('granted'))->toBeFalse();
    $component->assertNoRedirect();
    $component->assertDispatched(
        'notify',
        variant: 'danger',
        title: __('synauth::auth.permission_denied_title'),
        message: __('synauth::auth.permission_denied'),
    );
});

it('guardAction returns true and does not dispatch a toast when the permission is granted', function () {
    $user = User::factory()->has(Role::factory()->dev())->create();

    $componentClass = new class extends Component
    {
        use GuardsBackendPermission;

        public bool $granted = false;

        public function checkGuard(): void
        {
            $this->granted = $this->guardAction('anything.at.all');
        }

        public function render(): string
        {
            return '<div></div>';
        }
    };

    $component = Livewire::actingAs($user)
        ->test($componentClass::class)
        ->call('checkGuard');

    expect($component->get('granted'))->toBeTrue();
    $component->assertNotDispatched('notify');
    $component->assertNoRedirect();
});
