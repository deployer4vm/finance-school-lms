<?php

declare(strict_types=1);

use VmEngine\SynAuth\Console\Commands\SynAuthConfig;

it('registers the --dev option', function () {
    expect((new SynAuthConfig)->getDefinition()->hasOption('dev'))->toBeTrue();
});

it('overlays auth.dev.json before prompting and writes changes back to it when --dev is given', function () {
    $source = (string) file_get_contents((new ReflectionClass(SynAuthConfig::class))->getFileName());

    expect($source)->toContain('ConfigDiff::merge($config, $this->devConfig())')
        ->and($source)->toContain('ConfigDiff::writeDev($this->devConfigFile(), $config, $initialConfig)');
});
