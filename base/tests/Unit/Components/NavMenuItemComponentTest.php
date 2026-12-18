<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use VmEngine\Synapse\Components\Badge;
use VmEngine\Synapse\Components\NavBadge as NavBadgeComponent;

beforeEach(function () {
    view()->addNamespace('synapse', __DIR__.'/../../../resources/views');
    Blade::component(Badge::class, 'synapse-badge');
    Blade::component(NavBadgeComponent::class, 'synapse-nav-badge');
    Route::get('/nav-leaf', fn () => '')->name('nav.leaf');
    Route::getRoutes()->refreshNameLookups();

    $this->render = fn (array $item): string => trim(Blade::render(
        '<x-synapse::nav.menu-item :item="$item" itemKey="nav.leaf" />',
        ['item' => $item],
    ));
});

it('renders a leaf item as a navigating link', function () {
    $html = ($this->render)(['name' => 'Leaf', 'route' => 'nav.leaf', 'icon' => 'ph-house']);

    expect($html)->toContain('href="'.route('nav.leaf').'"')
        ->toContain('wire:navigate')
        ->toContain('ph ph-house')
        ->toContain('Leaf');
});

it('opens external items in a new tab without wire:navigate', function () {
    $html = ($this->render)(['name' => 'Docs', 'route' => 'nav.leaf', 'external' => true]);

    expect($html)->toContain('target="_blank" rel="noopener"')
        ->not->toContain('wire:navigate')
        ->toContain('ph-arrow-square-out')
        ->toContain('(opens in a new tab)');
});

it('wires an item with children to the synapseNavSubmenu component', function () {
    $html = ($this->render)([
        'name' => 'Parent',
        'sub' => ['child' => ['name' => 'Child', 'route' => 'nav.leaf']],
    ]);

    expect($html)->toContain('x-data="synapseNavSubmenu(')
        ->toContain('Child');
});

it('leaves the item out when the viewer may not access it', function () {
    if (! function_exists('can_access')) {
        function can_access(?string $acl = null): bool
        {
            return $acl !== 'nav.denied';
        }
    }

    $html = ($this->render)(['name' => 'Secret', 'route' => 'nav.leaf', 'acl' => 'nav.denied']);

    expect($html)->not->toContain('Secret');
});
