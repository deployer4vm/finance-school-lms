<?php

declare(strict_types=1);

use VmEngine\Synapse\Contracts\ModuleLifecycle;
use VmEngine\Synapse\Models\SynapseModule;

final class UpgradeCmdHooks implements ModuleLifecycle
{
    /** @var list<string> */
    public static array $calls = [];

    public function install(): void
    {
        self::$calls[] = 'install';
    }

    public function upgrade(string $from, string $to): void
    {
        self::$calls[] = "upgrade {$from}>{$to}";
    }

    public function uninstall(): void
    {
        self::$calls[] = 'uninstall';
    }
}

beforeEach(function () {
    UpgradeCmdHooks::$calls = [];
    config(['synapps.modules' => ['demo' => ['version' => '1.1.0', 'lifecycle' => UpgradeCmdHooks::class]]]);
});

it('installs a module it has not seen and records the version', function () {
    $this->artisan('synapps:module:upgrade')->assertSuccessful();

    expect(UpgradeCmdHooks::$calls)->toBe(['install'])
        ->and(SynapseModule::query()->where('module', 'demo')->value('version'))->toBe('1.1.0');
});

it('upgrades from the recorded version', function () {
    SynapseModule::create(['module' => 'demo', 'version' => '1.0.0']);

    $this->artisan('synapps:module:upgrade')->assertSuccessful();

    expect(UpgradeCmdHooks::$calls)->toBe(['upgrade 1.0.0>1.1.0']);
});

it('--pretend lists the plan and changes nothing', function () {
    $this->artisan('synapps:module:upgrade', ['--pretend' => true])
        ->expectsOutputToContain('install')
        ->assertSuccessful();

    expect(UpgradeCmdHooks::$calls)->toBe([])->and(SynapseModule::query()->count())->toBe(0);
});

it('--adopt records versions without running hooks', function () {
    $this->artisan('synapps:module:upgrade', ['--adopt' => true])->assertSuccessful();

    expect(UpgradeCmdHooks::$calls)->toBe([])->and(SynapseModule::query()->value('version'))->toBe('1.1.0');
});

it('reports everything up to date', function () {
    SynapseModule::create(['module' => 'demo', 'version' => '1.1.0']);

    $this->artisan('synapps:module:upgrade')->expectsOutputToContain('up to date')->assertSuccessful();
});

it('fails before running anything when a requirement is unmet', function () {
    config(['synapps.modules.demo.requires' => ['fm' => '^2.0']]);

    $this->artisan('synapps:module:upgrade')->expectsOutputToContain('requires fm ^2.0')->assertFailed();

    expect(UpgradeCmdHooks::$calls)->toBe([]);
});

it('rejects an unknown module id', function () {
    $this->artisan('synapps:module:upgrade', ['module' => 'nope'])->assertFailed();
});
