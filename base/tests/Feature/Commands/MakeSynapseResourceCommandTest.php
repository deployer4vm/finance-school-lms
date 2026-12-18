<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;

beforeEach(function () {
    $this->originalBasePath = base_path();
    $this->sandbox = sys_get_temp_dir().'/synapse-make-resource-'.bin2hex(random_bytes(6));
    mkdir($this->sandbox.'/synapps/modules/shop/src', 0755, true);
    app()->setBasePath($this->sandbox);
});

afterEach(function () {
    app()->setBasePath($this->originalBasePath);
    (new Filesystem)->deleteDirectory($this->sandbox);
});

it('generates a resource declaration class through synapps:make', function () {
    $this->artisan('synapps:make', [
        'object' => 'synapse-resource',
        'module' => 'shop',
        'name' => 'ProductVariant',
    ])->assertSuccessful();

    $file = $this->sandbox.'/synapps/modules/shop/src/Resources/ProductVariantResource.php';

    expect($file)->toBeFile();

    $source = (string) file_get_contents($file);

    expect($source)
        ->toContain('declare(strict_types=1);')
        ->toContain('namespace SynApps\\Modules\\Shop\\Resources;')
        ->toContain('class ProductVariantResource extends Resource')
        ->toContain('return \\SynApps\\Modules\\Shop\\Models\\ProductVariant::class;')
        ->toContain("return 'shop';")
        ->toContain("return 'shop.product_variant';")
        ->toContain('public function fields(): array');
});

it('does not double the Resource suffix', function () {
    $this->artisan('synapps:make', [
        'object' => 'synapse-resource',
        'module' => 'shop',
        'name' => 'ProductResource',
    ])->assertSuccessful();

    $source = (string) file_get_contents($this->sandbox.'/synapps/modules/shop/src/Resources/ProductResource.php');

    expect($source)->toContain('class ProductResource extends Resource')
        ->toContain('Models\\Product::class');
});
