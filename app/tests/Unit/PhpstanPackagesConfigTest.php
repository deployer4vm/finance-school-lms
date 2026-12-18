<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

/** @return array{paths: list<string>, analyseAndScan: list<string>, analyse: list<string>} */
function hostPhpstanPackageScope(): array
{
    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'finance-school-phpstan-'.bin2hex(random_bytes(12));
    $packages = [
        'synmod-cms' => [
            'dirs' => ['src/Models', 'resources', 'tests', 'database'],
            'exclude' => 'src/Models/CmsScoutSearchable.php',
        ],
        'synapse' => [
            'dirs' => ['src/Models', 'examples'],
            'exclude' => 'src/Models/ScoutSearchable.php',
        ],
        'synapps-tenancy' => ['dirs' => ['src'], 'exclude' => '*/tests/*'],
        'synmod-pm' => ['dirs' => ['src', 'scripts'], 'exclude' => null],
    ];

    try {
        File::makeDirectory($root);
        File::copy(dirname(__DIR__, 2).'/phpstan-packages.php', $root.'/phpstan-packages.php');
        foreach ($packages as $package => $definition) {
            $path = $root.'/packages/'.$package;
            foreach ($definition['dirs'] as $directory) {
                File::ensureDirectoryExists($path.'/'.$directory);
            }
            if ($definition['exclude'] !== null) {
                File::put($path.'/phpstan.neon', "parameters:\n    paths:\n        - src\n    excludePaths:\n        - ".$definition['exclude']."\n");
            }
        }

        $config = require $root.'/phpstan-packages.php';
        $prefix = str_replace('\\', '/', $root).'/';
        $relative = fn (array $list): array => array_map(fn (string $path): string => str_replace($prefix, '', str_replace('\\', '/', $path)), $list);

        return [
            'paths' => $relative($config['parameters']['paths']),
            'analyseAndScan' => $relative($config['parameters']['excludePaths']['analyseAndScan']),
            'analyse' => $relative($config['parameters']['excludePaths']['analyse']),
        ];
    } finally {
        File::deleteDirectory($root);
    }
}

it('analyses only each package\'s declared paths', function () {
    $scope = hostPhpstanPackageScope();

    expect($scope['paths'])->toContain('packages/synmod-cms/src', 'packages/synapse/src')
        ->not->toContain('packages/synmod-cms/resources', 'packages/synmod-cms/tests');
});

it('excludes everything else in a package, so phpstan analyse keeps the scope', function () {
    expect(hostPhpstanPackageScope()['analyse'])->toContain(
        'packages/synmod-cms/resources',
        'packages/synmod-cms/tests',
        'packages/synmod-cms/database',
        'packages/synmod-pm/scripts',
        'packages/synapse/examples',
    );
});

it('carries over a package-specific excludePaths entry', function () {
    expect(hostPhpstanPackageScope()['analyse'])->toContain(
        'packages/synmod-cms/src/Models/CmsScoutSearchable.php',
        'packages/synapse/src/Models/ScoutSearchable.php',
        'packages/synapps-tenancy/*/tests/*',
    );
});

it('never parses Blade templates or package vendor and build directories', function () {
    expect(hostPhpstanPackageScope()['analyseAndScan'])->toContain('*.blade.php', 'packages/*/vendor/*', 'packages/*/build/*');
});
