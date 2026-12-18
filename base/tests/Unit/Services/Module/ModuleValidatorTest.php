<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use VmEngine\Synapse\Services\Module\ModuleValidator;

beforeEach(function () {
    $this->dirs = [];
    /** @param array<string, mixed> $overrides */
    $this->manifest = function (array $overrides = [], array $remove = [], ?array $moduleSchema = null): string {
        $dir = sys_get_temp_dir().'/synapse-module-'.bin2hex(random_bytes(5));
        mkdir($dir, 0777, true);
        $this->dirs[] = $dir;

        $manifest = array_merge([
            'contract' => 2,
            'id' => 'demo',
            'id_case' => ['snake' => 'demo', 'pascal' => 'Demo', 'slug' => 'demo', 'studly' => 'demo'],
            'name' => 'Demo',
            'version' => '1.0.0',
            'url_prefix' => 'demo',
            'dependencies' => ['npm' => ['main' => new stdClass, 'dev' => new stdClass], 'composer' => ['main' => new stdClass, 'dev' => new stdClass]],
        ], $overrides);

        foreach ($remove as $key) {
            unset($manifest[$key]);
        }

        file_put_contents($dir.'/module.json', json_encode($manifest, JSON_PRETTY_PRINT));

        if ($moduleSchema !== null) {
            file_put_contents($dir.'/module.schema.json', json_encode($moduleSchema));
        }

        return $dir.'/module.json';
    };
    $this->validate = fn (string $path) => (new ModuleValidator)->validate($path);
});

afterEach(fn () => array_map(fn (string $dir) => File::deleteDirectory($dir), $this->dirs));

it('accepts a valid contract 2 module without findings', function () {
    $report = ($this->validate)(($this->manifest)());

    expect($report->ok())->toBeTrue()
        ->and($report->errors)->toBe([])
        ->and($report->warnings)->toBe([])
        ->and($report->legacy)->toBeFalse()
        ->and($report->moduleId)->toBe('demo');
});

it('reports missing core keys as errors', function () {
    $report = ($this->validate)(($this->manifest)([], ['version', 'id_case']));

    expect($report->ok())->toBeFalse()
        ->and(array_column($report->errors, 'path'))->toContain('/version', '/id_case');
});

it('rejects an id_case that disagrees with the id', function () {
    $report = ($this->validate)(($this->manifest)(['id' => 'pm', 'id_case' => ['snake' => 'pm', 'pascal' => 'PM', 'slug' => 'pm', 'studly' => 'pm']]));

    expect(array_column($report->errors, 'path'))->toBe(['/id_case/pascal']);
});

it('accepts either the camel or the studly form for id_case.studly', function (string $studly) {
    $report = ($this->validate)(($this->manifest)(['id' => 'pm', 'id_case' => ['snake' => 'pm', 'pascal' => 'Pm', 'slug' => 'pm', 'studly' => $studly]]));

    expect($report->ok())->toBeTrue();
})->with(['pm', 'Pm']);

it('warns about builder-computed keys instead of failing', function () {
    $report = ($this->validate)(($this->manifest)(['is_package' => true, 'namespaces' => []]));

    expect($report->ok())->toBeTrue()
        ->and(array_column($report->warnings, 'path'))->toBe(['/is_package', '/namespaces'])
        ->and($report->warnings[0]['message'])->toContain('computed by the config builder');
});

it('treats undeclared keys as notices and validates keys a module.schema.json declares', function () {
    $schema = ['type' => 'object', 'properties' => ['currency' => ['type' => 'string']]];

    $undeclared = ($this->validate)(($this->manifest)(['currency' => 'IDR']));
    $declared = ($this->validate)(($this->manifest)(['currency' => 'IDR'], [], $schema));
    $wrong = ($this->validate)(($this->manifest)(['currency' => 5], [], $schema));

    expect(array_column($undeclared->notices, 'path'))->toBe(['/currency'])
        ->and($declared->notices)->toBe([])
        ->and($declared->ok())->toBeTrue()
        ->and(array_column($wrong->errors, 'path'))->toBe(['/currency']);
});

it('downgrades every finding to a warning for a legacy module without contract', function () {
    $report = ($this->validate)(($this->manifest)([], ['contract', 'version']));

    expect($report->legacy)->toBeTrue()
        ->and($report->ok())->toBeTrue()
        ->and(array_column($report->warnings, 'path'))->toContain('/contract', '/version');
});

it('reports unreadable JSON as an error', function () {
    $path = ($this->manifest)();
    file_put_contents($path, '{ nope');

    expect(($this->validate)($path)->errors)->toBe([['path' => '/', 'message' => 'is not valid JSON']]);
});
