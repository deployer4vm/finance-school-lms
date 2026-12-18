<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;
use VmEngine\Synapse\Services\Module\ModuleRequirements;
use VmEngine\Synapse\SynapseServiceProvider;

$modules = fn (array $requires, string $fm = '2.2.0'): array => [
    'fm' => ['version' => $fm],
    'cms' => ['version' => '2.5.0', 'requires' => $requires],
];

it('is satisfied when every constraint holds', function () use ($modules) {
    expect((new ModuleRequirements)->unmet($modules(['fm' => '^2.0', 'synapse' => '^4.0']), '4.0.1'))->toBe([]);
});

it('reports a version that does not satisfy the constraint', function () use ($modules) {
    expect((new ModuleRequirements)->unmet($modules(['fm' => '^3.0']), '4.0.0'))
        ->toBe(['Module cms requires fm ^3.0, found 2.2.0.']);
});

it('reports a required module that is not installed', function () use ($modules) {
    expect((new ModuleRequirements)->unmet($modules(['crm' => '^1.0']), '4.0.0'))
        ->toBe(['Module cms requires crm ^1.0, but it is not installed.']);
});

it('checks the synapse constraint and skips it when the core version is unknown', function () use ($modules) {
    expect((new ModuleRequirements)->unmet($modules(['synapse' => '^5.0']), '4.0.0'))
        ->toBe(['Module cms requires synapse ^5.0, found 4.0.0.'])
        ->and((new ModuleRequirements)->unmet($modules(['synapse' => '^5.0']), null))->toBe([]);
});

it('reports an invalid constraint instead of throwing', function () use ($modules) {
    expect((new ModuleRequirements)->unmet($modules(['fm' => 'banana']), '4.0.0')[0])->toContain('invalid constraint');
});

it('logs one warning per unmet constraint at boot', function () {
    config(['synapps.modules' => ['cms' => ['version' => '2.5.0', 'requires' => ['fm' => '^2.0']]]]);
    Log::shouldReceive('warning')->once()->with('[synapse] Module cms requires fm ^2.0, but it is not installed.');

    (new SynapseServiceProvider($this->app))->logUnmetModuleRequirements();
});
