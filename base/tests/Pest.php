<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;
use VmEngine\Synapse\Contracts\ResourceAuthorizer;
use VmEngine\Synapse\SynapseViewServiceProvider;

/*
|--------------------------------------------------------------------------
| Pest Configuration
|--------------------------------------------------------------------------
|
| Configure Pest to use Orchestra Testbench for Laravel package testing.
|
*/

uses(TestCase::class)->in('Feature', 'Unit');

/**
 * Register every x-synapse-* Blade component exactly as SynapseViewServiceProvider does (that
 * provider does not boot in isolated package tests).
 */
function registerSynapseComponents(): void
{
    $method = new ReflectionMethod(SynapseViewServiceProvider::class, 'registerSynapseComponents');
    $method->invoke(new SynapseViewServiceProvider(app()));
}

/**
 * Bind a ResourceAuthorizer for the test: true/false for every action, or a callback that
 * receives the action name.
 *
 * @param  bool|Closure(string): bool  $allow
 */
function authorizeResources(bool|Closure $allow = true): void
{
    app()->instance(ResourceAuthorizer::class, new class($allow) implements ResourceAuthorizer
    {
        /** @param  bool|Closure(string): bool  $allow */
        public function __construct(private readonly bool|Closure $allow) {}

        public function allows(VmEngine\Synapse\Resources\Resource $resource, string $action, ?Model $record = null): bool
        {
            return is_bool($this->allow) ? $this->allow : ($this->allow)($action);
        }
    });
}

/**
 * Enable the opt-in searchable feature for a test by running its migration.
 */
function setUpSearchable(): void
{
    test()->artisan('migrate', [
        '--path' => realpath(__DIR__.'/../database/migrations/searchable'),
        '--realpath' => true,
    ])->assertExitCode(0);
}
