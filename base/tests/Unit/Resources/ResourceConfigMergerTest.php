<?php

declare(strict_types=1);

use Tests\Support\Resources\ProductResource;
use VmEngine\Synapse\Resources\ResourceConfigMerger;
use VmEngine\Synapse\Resources\ResourceRegistry;

/**
 * Merge ProductResource into the given synapps config and return the result.
 *
 * @param  array<string, mixed>  $synapps
 * @return array<string, mixed>
 */
function mergeProductInto(array $synapps): array
{
    config(['synapps' => $synapps]);
    $registry = new ResourceRegistry;
    $registry->register(ProductResource::class);
    (new ResourceConfigMerger)->merge($registry);

    return (array) config('synapps');
}

it('adds a nav sub-entry under the existing module menu', function () {
    $config = mergeProductInto([
        'nav' => ['backend' => ['shop' => ['name' => 'Shop', 'position' => 3, 'sub' => ['other' => ['id' => 'other']]]]],
        'modules' => ['shop' => ['id' => 'shop']],
    ]);

    expect($config['nav']['backend']['shop']['name'])->toBe('Shop')
        ->and($config['nav']['backend']['shop']['sub'])->toHaveKeys(['other', 'product'])
        ->and($config['nav']['backend']['shop']['sub']['product'])->toMatchArray([
            'id' => 'product',
            'name' => 'Products',
            'route' => 'shop.product.index',
            'icon' => 'ph ph-table',
            'acl' => 'shop.product',
        ]);
});

it('creates the module menu when the module has none', function () {
    $config = mergeProductInto(['nav' => ['backend' => []], 'modules' => ['shop' => ['id' => 'shop']]]);

    expect($config['nav']['backend']['shop'])->toMatchArray(['name' => 'Shop', 'icon' => 'ph ph-table'])
        ->and($config['nav']['backend']['shop']['sub']['product']['route'])->toBe('shop.product.index');
});

it('adds no searchables entry: the search index already imports every nav item', function () {
    $config = mergeProductInto(['nav' => ['backend' => []], 'modules' => ['shop' => ['id' => 'shop']]]);

    // A second "searchables" entry would show each resource twice in global search.
    expect($config['modules']['shop'])->not->toHaveKey('searchables');
});

it('never overwrites what module.json already declared', function () {
    $config = mergeProductInto([
        'nav' => ['backend' => ['shop' => ['name' => 'Shop', 'sub' => ['product' => ['id' => 'product', 'name' => 'Catalogue', 'route' => 'shop.catalogue']]]]],
        'modules' => ['shop' => ['id' => 'shop']],
    ]);

    expect($config['nav']['backend']['shop']['sub']['product']['name'])->toBe('Catalogue');
});

it('gives an open resource a nav entry without an acl key, so the sidebar shows it to everyone', function () {
    config(['synapps' => ['nav' => ['backend' => []], 'modules' => ['shop' => ['id' => 'shop']]]]);
    $registry = new ResourceRegistry;
    $registry->registerInstance(new class extends ProductResource
    {
        public function acl(): ?string
        {
            return null;
        }
    });

    (new ResourceConfigMerger)->merge($registry);

    // The nav components call can_access($item['acl'] ?? null): an empty string is not "no acl",
    // synapps-auth rejects it as an invalid ability and hides the item even from a dev.
    expect(config('synapps.nav.backend.shop.sub.product'))->not->toHaveKey('acl');
});

it('leaves ACL alone: synapps-auth reads it from module.json', function () {
    $config = mergeProductInto(['nav' => ['backend' => []], 'modules' => ['shop' => ['id' => 'shop']]]);

    expect($config['modules']['shop'])->not->toHaveKey('acl');
});
