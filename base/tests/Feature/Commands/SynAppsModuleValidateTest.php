<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->sandbox = sys_get_temp_dir().'/synapse-validate-'.bin2hex(random_bytes(5));
    File::ensureDirectoryExists($this->sandbox);
    $this->originalBasePath = base_path();
    app()->setBasePath($this->sandbox);

    $this->module = function (string $name, array $manifest): string {
        $dir = $this->sandbox.'/mods/'.$name;
        File::ensureDirectoryExists($dir);
        File::put($dir.'/module.json', json_encode($manifest, JSON_PRETTY_PRINT));

        return $dir;
    };
    $this->valid = [
        'contract' => 2, 'id' => 'demo', 'id_case' => ['snake' => 'demo', 'pascal' => 'Demo', 'slug' => 'demo', 'studly' => 'demo'],
        'name' => 'Demo', 'version' => '1.0.0', 'url_prefix' => 'demo',
        'dependencies' => ['npm' => ['main' => new stdClass, 'dev' => new stdClass], 'composer' => ['main' => new stdClass, 'dev' => new stdClass]],
    ];
});

afterEach(function () {
    app()->setBasePath($this->originalBasePath);
    File::deleteDirectory($this->sandbox);
});

it('succeeds for a valid contract 2 module', function () {
    $dir = ($this->module)('demo', $this->valid);

    $this->artisan('synapps:module:validate', ['--path' => [$dir]])->assertSuccessful();
});

it('fails and names the path for an invalid contract 2 module', function () {
    $dir = ($this->module)('bad', array_diff_key($this->valid, ['version' => 1]));

    $this->artisan('synapps:module:validate', ['--path' => [$dir]])
        ->expectsOutputToContain('/version')
        ->assertFailed();
});

it('only warns for a legacy module', function () {
    $dir = ($this->module)('old', array_diff_key($this->valid, ['contract' => 1]));

    $this->artisan('synapps:module:validate', ['--path' => [$dir]])
        ->expectsOutputToContain('legacy contract 1')
        ->assertSuccessful();
});

it('filters by module id', function () {
    $good = ($this->module)('demo', $this->valid);
    $bad = ($this->module)('bad', array_merge(array_diff_key($this->valid, ['version' => 1]), ['id' => 'bad', 'id_case' => ['snake' => 'bad', 'pascal' => 'Bad', 'slug' => 'bad', 'studly' => 'bad']]));

    $this->artisan('synapps:module:validate', ['id' => 'demo', '--path' => [$good, $bad]])->assertSuccessful();
});

it('--fix adds the contract, drops is_package and then passes', function () {
    $dir = ($this->module)('old', array_diff_key($this->valid, ['contract' => 1]) + ['is_package' => true]);

    $this->artisan('synapps:module:validate', ['--fix' => true, '--path' => [$dir]])->assertSuccessful();

    $fixed = json_decode(File::get($dir.'/module.json'), true);
    expect($fixed['contract'])->toBe(2)->and($fixed)->not->toHaveKey('is_package');
});

it('reports a module once when two paths resolve to the same file', function () {
    $dir = ($this->module)('demo', $this->valid);
    $link = $this->sandbox.'/mods/demo-link';
    symlink($dir, $link);

    $exit = Artisan::call('synapps:module:validate', ['--path' => [$dir, $link]]);

    expect($exit)->toBe(0)->and(substr_count(Artisan::output(), 'demo: ok'))->toBe(1);
});
