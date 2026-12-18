<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Tests\Support\Resources\ProductResource;
use VmEngine\Synapse\Contracts\ResourceAuthorizer;
use VmEngine\Synapse\Resources\FailClosedResourceAuthorizer;
use VmEngine\Synapse\Resources\Resource;
use VmEngine\Synapse\Resources\ResourceRegistry;
use VmEngine\Synapse\SynapseServiceProvider;

it('binds the registry as a singleton and the fail-closed authorizer by default', function () {
    expect(app(ResourceRegistry::class))->toBe(app(ResourceRegistry::class))
        ->and(app(ResourceAuthorizer::class))->toBeInstanceOf(FailClosedResourceAuthorizer::class);
});

it('loads the registry from module config on first use', function () {
    config(['synapps.modules' => ['shop' => ['resources' => [ProductResource::class]]]]);
    app()->forgetInstance(ResourceRegistry::class);

    expect(app(ResourceRegistry::class)->has('product'))->toBeTrue();
});

it('merges resource nav entries at boot', function () {
    config(['synapps.modules' => ['shop' => ['id' => 'shop', 'resources' => [ProductResource::class]]], 'synapps.nav.backend' => []]);
    app()->forgetInstance(ResourceRegistry::class);

    (new SynapseServiceProvider(app()))->bootResources();

    expect(config('synapps.nav.backend.shop.sub.product.route'))->toBe('shop.product.index');
});

it('only logs a broken resource declaration in the console, so artisan keeps working', function () {
    config(['synapps.modules' => ['shop' => ['id' => 'shop', 'resources' => ['Nope\\Missing']]]]);
    app()->forgetInstance(ResourceRegistry::class);
    Log::spy();

    (new SynapseServiceProvider(app()))->bootResources();

    Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'Nope\\Missing'))->once();
});

it('uses an authorizer another package bound', function () {
    $custom = new class implements ResourceAuthorizer
    {
        public function allows(Resource $resource, string $action, ?Model $record = null): bool
        {
            return true;
        }
    };

    app()->instance(ResourceAuthorizer::class, $custom);

    expect(app(ResourceAuthorizer::class))->toBe($custom);
});
