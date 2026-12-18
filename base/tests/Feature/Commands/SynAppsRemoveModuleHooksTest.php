<?php

declare(strict_types=1);

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use VmEngine\Synapse\Console\Commands\SynAppsDiscover;
use VmEngine\Synapse\Contracts\ModuleLifecycle;
use VmEngine\Synapse\Models\SynapseModule;

final class RemoveCmdHooks implements ModuleLifecycle
{
    public static int $uninstalled = 0;

    public function install(): void {}

    public function upgrade(string $from, string $to): void {}

    public function uninstall(): void
    {
        self::$uninstalled++;
    }
}

beforeEach(function () {
    RemoveCmdHooks::$uninstalled = 0;
    $this->modulePath = base_path('synapps/modules/demo-hooked');
    mkdir($this->modulePath, 0755, true);
    file_put_contents($this->modulePath.'/module.json', json_encode(['id' => 'demo_hooked', 'lifecycle' => RemoveCmdHooks::class]));
    SynapseModule::create(['module' => 'demo_hooked', 'version' => '1.0.0']);

    $this->app->bind(SynAppsDiscover::class, fn () => new class extends Command
    {
        protected $signature = 'synapps:discover';

        public function handle(): int
        {
            return self::SUCCESS;
        }
    });
});

afterEach(function () {
    (new Filesystem)->deleteDirectory($this->modulePath);
    (new Filesystem)->deleteDirectory(base_path('.trash'));
});

it('runs the uninstall hook and forgets the module before removing it', function () {
    $this->artisan('synapps:remove-module', ['moduleName' => 'demo-hooked', '--force' => true])->assertSuccessful();

    expect(RemoveCmdHooks::$uninstalled)->toBe(1)
        ->and(SynapseModule::query()->where('module', 'demo_hooked')->exists())->toBeFalse();
});

it('--no-hooks skips the hook', function () {
    $this->artisan('synapps:remove-module', ['moduleName' => 'demo-hooked', '--force' => true, '--no-hooks' => true])->assertSuccessful();

    expect(RemoveCmdHooks::$uninstalled)->toBe(0);
});

it('keeps the module when the hook fails', function () {
    file_put_contents($this->modulePath.'/module.json', json_encode(['id' => 'demo_hooked', 'lifecycle' => 'Not\\A\\Real\\Class']));

    $this->artisan('synapps:remove-module', ['moduleName' => 'demo-hooked', '--force' => true])->assertFailed();

    expect($this->modulePath)->toBeDirectory();
});

it('fails cleanly, keeping the module, when module.json is not valid JSON', function () {
    file_put_contents($this->modulePath.'/module.json', '{ nope');

    $this->artisan('synapps:remove-module', ['moduleName' => 'demo-hooked', '--force' => true])
        ->expectsOutputToContain('Uninstall hook failed')
        ->assertFailed();

    expect($this->modulePath)->toBeDirectory();
});

it('still removes a module with a broken module.json when --no-hooks is given', function () {
    file_put_contents($this->modulePath.'/module.json', '{ nope');

    $this->artisan('synapps:remove-module', ['moduleName' => 'demo-hooked', '--force' => true, '--no-hooks' => true])->assertSuccessful();

    expect($this->modulePath)->not->toBeDirectory();
});
