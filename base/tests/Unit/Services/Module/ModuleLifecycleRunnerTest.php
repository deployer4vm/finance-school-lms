<?php

declare(strict_types=1);

use VmEngine\Synapse\Contracts\ModuleLifecycle;
use VmEngine\Synapse\Models\SynapseModule;
use VmEngine\Synapse\Services\Module\ModuleLifecycleRunner;

class RunnerTestHooks implements ModuleLifecycle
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

final class RunnerTestBrokenHooks extends RunnerTestHooks
{
    public function install(): void
    {
        throw new RuntimeException('boom');
    }
}

beforeEach(function () {
    RunnerTestHooks::$calls = [];
    $this->runner = new ModuleLifecycleRunner;
    $this->modules = fn (string $version, ?string $hooks = RunnerTestHooks::class): array => ['demo' => ['version' => $version] + ($hooks ? ['lifecycle' => $hooks] : [])];
});

it('plans install, upgrade, downgrade and none from the recorded version', function () {
    SynapseModule::create(['module' => 'demo', 'version' => '1.0.0']);

    $type = fn (string $declared) => $this->runner->plan(($this->modules)($declared))[0]->type;

    expect($type('1.1.0'))->toBe('upgrade')
        ->and($type('0.9.0'))->toBe('downgrade')
        ->and($type('1.0.0'))->toBe('none');

    SynapseModule::query()->delete();
    expect($type('1.0.0'))->toBe('install');
});

it('installs on first sight, calling the hook once and recording the version', function () {
    $this->runner->run($this->runner->plan(($this->modules)('1.0.0'))[0]);

    expect(RunnerTestHooks::$calls)->toBe(['install'])
        ->and(SynapseModule::query()->where('module', 'demo')->value('version'))->toBe('1.0.0');
});

it('upgrades with the from/to versions', function () {
    SynapseModule::create(['module' => 'demo', 'version' => '1.0.0']);

    $this->runner->run($this->runner->plan(($this->modules)('1.2.0'))[0]);

    expect(RunnerTestHooks::$calls)->toBe(['upgrade 1.0.0>1.2.0'])
        ->and(SynapseModule::query()->where('module', 'demo')->value('version'))->toBe('1.2.0');
});

it('records the version without a lifecycle class', function () {
    $this->runner->run($this->runner->plan(($this->modules)('1.0.0', null))[0]);

    expect(RunnerTestHooks::$calls)->toBe([])
        ->and(SynapseModule::query()->where('module', 'demo')->exists())->toBeTrue();
});

it('records nothing and rethrows when a hook fails', function () {
    $action = $this->runner->plan(($this->modules)('1.0.0', RunnerTestBrokenHooks::class))[0];

    expect(fn () => $this->runner->run($action))->toThrow(RuntimeException::class, 'boom')
        ->and(SynapseModule::query()->count())->toBe(0);
});

it('does nothing for a downgrade and never runs hooks when adopting', function () {
    SynapseModule::create(['module' => 'demo', 'version' => '2.0.0']);
    $this->runner->run($this->runner->plan(($this->modules)('1.0.0'))[0]);
    expect(RunnerTestHooks::$calls)->toBe([])->and(SynapseModule::query()->value('version'))->toBe('2.0.0');

    $this->runner->adopt($this->runner->plan(($this->modules)('3.0.0'))[0]);
    expect(RunnerTestHooks::$calls)->toBe([])->and(SynapseModule::query()->value('version'))->toBe('3.0.0');
});

it('rejects a lifecycle class that does not implement the contract', function () {
    $action = $this->runner->plan(($this->modules)('1.0.0', stdClass::class))[0];

    expect(fn () => $this->runner->run($action))->toThrow(InvalidArgumentException::class);
});

it('uninstall runs the hook and forgets the module', function () {
    SynapseModule::create(['module' => 'demo', 'version' => '1.0.0']);

    $this->runner->uninstall('demo', RunnerTestHooks::class);

    expect(RunnerTestHooks::$calls)->toBe(['uninstall'])->and(SynapseModule::query()->count())->toBe(0);
});
