<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use VmEngine\Synapse\Services\Module\ModuleValidator;
use VmEngine\Synapse\Services\ModuleGenerator\ModuleGeneratorService;

it('generates a module.json that satisfies contract 2', function () {
    $dir = sys_get_temp_dir().'/synapse-gen-'.bin2hex(random_bytes(5));
    mkdir($dir, 0777, true);
    $service = app(ModuleGeneratorService::class);

    (fn () => $this->generateModuleJson($dir, 'demo_thing', ['display_name' => 'Demo Thing']))->call($service);

    $report = (new ModuleValidator)->validate($dir.'/module.json');
    (new Filesystem)->deleteDirectory($dir);

    expect($report->legacy)->toBeFalse()->and($report->errors)->toBe([]);
});
