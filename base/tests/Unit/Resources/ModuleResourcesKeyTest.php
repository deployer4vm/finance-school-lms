<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Tests\Support\Resources\ProductResource;
use VmEngine\Synapse\Services\Module\ModuleValidator;

beforeEach(function () {
    $this->manifestDir = sys_get_temp_dir().'/synapse-res-'.bin2hex(random_bytes(6));
    mkdir($this->manifestDir);
});

afterEach(function () {
    File::deleteDirectory($this->manifestDir);
});

/** @param  array<string, mixed>  $extra */
function manifestWith(string $dir, array $extra): string
{
    file_put_contents($dir.'/module.json', json_encode(array_merge([
        'contract' => 2,
        'id' => 'shop',
        'id_case' => ['snake' => 'shop', 'pascal' => 'Shop', 'slug' => 'shop', 'studly' => 'shop'],
        'name' => 'Shop',
        'version' => '1.0.0',
        'url_prefix' => 'shop',
        'dependencies' => ['npm' => new stdClass, 'composer' => new stdClass],
    ], $extra)));

    return $dir.'/module.json';
}

it('accepts a list of resource class names', function () {
    $report = (new ModuleValidator)->validate(manifestWith($this->manifestDir, [
        'resources' => [ProductResource::class],
        'acl' => ['product' => ['label' => 'Product', 'create' => 1, 'read' => 1, 'update' => 1, 'delete' => 1]],
    ]));

    expect($report->errors)->toBe([])
        ->and($report->warnings)->toBe([])
        ->and(collect($report->notices)->pluck('path'))->not->toContain('/resources');
});

it('warns when a resource acl has no matching acl block in module.json', function () {
    $report = (new ModuleValidator)->validate(manifestWith($this->manifestDir, ['resources' => [ProductResource::class]]));

    expect(collect($report->warnings)->pluck('message')->implode(' '))
        ->toContain('shop.product')
        ->toContain('"acl"');
});

it('finds a resource acl declared as a sub-feature', function () {
    $sub = new class extends ProductResource
    {
        public function acl(): ?string
        {
            return 'shop.catalog.product';
        }
    };

    $report = (new ModuleValidator)->validate(manifestWith($this->manifestDir, [
        'resources' => [$sub::class],
        'acl' => ['catalog' => ['label' => 'Catalog', 'read' => 1, 'sub' => ['product' => ['label' => 'Product', 'read' => 1]]]],
    ]));

    expect($report->warnings)->toBe([]);
});

it('warns when a resource acl does not belong to the module', function () {
    $foreign = new class extends ProductResource
    {
        public function acl(): ?string
        {
            return 'blog.product';
        }
    };

    $report = (new ModuleValidator)->validate(manifestWith($this->manifestDir, ['resources' => [$foreign::class]]));

    expect(collect($report->warnings)->pluck('message')->implode(' '))->toContain('must start with "shop."');
});

it('rejects a resources value that is not a list', function () {
    $report = (new ModuleValidator)->validate(manifestWith($this->manifestDir, ['resources' => 'nope']));

    expect(collect($report->errors)->pluck('path'))->toContain('/resources');
});

it('warns when a listed resource class cannot be found', function () {
    $report = (new ModuleValidator)->validate(manifestWith($this->manifestDir, ['resources' => ['Nope\\Missing']]));

    expect(collect($report->warnings)->pluck('message')->implode(' '))->toContain('not found');
});

it('notes a resource that declares no acl as open', function () {
    $open = new class extends ProductResource
    {
        public function acl(): ?string
        {
            return null;
        }
    };

    $report = (new ModuleValidator)->validate(manifestWith($this->manifestDir, ['resources' => [$open::class]]));

    expect(collect($report->notices)->pluck('message')->implode(' '))->toContain('open');
});
