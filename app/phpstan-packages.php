<?php

declare(strict_types=1);

/*
 * Scopes the host PHPStan run to what each packages/* package analyses itself.
 *
 * Every package's own phpstan.neon names its `paths` (today: src) and `excludePaths`
 * (optional-dependency files such as CmsScoutSearchable). The host run mirrors that:
 *
 * - `paths`: each package's declared paths (default `src` when it has no phpstan.neon).
 * - `excludePaths`: the package's own excludes, plus every other top-level entry of the
 *   package (tests/, resources/, database/, examples/, scripts, …). Excluding — not just
 *   leaving them out of `paths` — matters because `phpstan analyse packages/<name>/`
 *   (how module packages are checked) replaces `paths` with the CLI argument, while
 *   `excludePaths` still applies.
 *
 * vendor/ is never listed: PHPStan walks each path (following symlinks) before applying
 * excludePaths, and a standalone package's orchestra/testbench-core/laravel/vendor links
 * back to vendor/ itself, so that walk never ends.
 *
 * Returns array{parameters: array{paths: list<string>, excludePaths: array{analyseAndScan: list<string>, analyse: list<string>}}}.
 */

/**
 * The `paths:` and `excludePaths:` list items of a package phpstan.neon, relative to the package.
 *
 * ponytail: line-based read of `    key:` followed by `        - item` lines — the only shape
 * our package configs use for these two keys. Swap in a NEON parser if a package ever uses
 * inline lists or excludePaths' analyse/analyseAndScan sub-keys.
 *
 * @return array{paths: list<string>, excludePaths: list<string>}
 */
$packagePhpstanScope = static function (string $neonFile): array {
    $scope = ['paths' => [], 'excludePaths' => []];
    $current = null;

    foreach (file($neonFile, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (preg_match('/^ {4}(paths|excludePaths):\s*$/', $line, $match) === 1) {
            $current = $match[1];

            continue;
        }

        if ($current !== null && preg_match('/^ {8}-\s*(.+?)\s*$/', $line, $match) === 1) {
            $scope[$current][] = trim($match[1], '\'"');

            continue;
        }

        if (trim($line) !== '' && preg_match('/^ {8}/', $line) !== 1) {
            $current = null;
        }
    }

    return $scope;
};

$paths = [];
// Never parsed at all.
$neverParse = [
    // Second guard for anything under packages/ passed on the CLI (see vendor/ note above).
    __DIR__.'/packages/*/vendor/*',
    __DIR__.'/packages/*/build/*',
    // Blade templates are not PHP; a .blade.php that isn't valid PHP stops the whole
    // run at a syntax error and hides every other finding.
    '*.blade.php',
];
// Outside each package's own scope: not analysed, but still scanned so src/ symbols resolve.
$excludePaths = [];

foreach (glob(__DIR__.'/packages/*', GLOB_ONLYDIR) ?: [] as $package) {
    $scope = file_exists($package.'/phpstan.neon')
        ? $packagePhpstanScope($package.'/phpstan.neon')
        : ['paths' => ['src'], 'excludePaths' => []];

    $analysed = array_values(array_filter(
        array_map(fn (string $path): string => $package.'/'.rtrim($path, '/'), $scope['paths']),
        'file_exists',
    ));

    if ($analysed === []) {
        continue;
    }

    array_push($paths, ...$analysed);

    foreach ($scope['excludePaths'] as $exclude) {
        $excludePaths[] = $package.'/'.$exclude;
    }

    foreach (glob($package.'/{,.}*', GLOB_BRACE) ?: [] as $entry) {
        $name = basename($entry);

        if (in_array($name, ['.', '..', 'vendor', 'node_modules', '.git', 'build'], true) || in_array($entry, $analysed, true)) {
            continue;
        }

        if (is_dir($entry) || str_ends_with($name, '.php')) {
            $excludePaths[] = $entry;
        }
    }
}

// The structured form is required here: PHPStan only normalizes the plain-list
// `excludePaths` shorthand when it comes from a NEON file.
return ['parameters' => [
    'paths' => $paths,
    'excludePaths' => ['analyseAndScan' => $neverParse, 'analyse' => $excludePaths],
]];
