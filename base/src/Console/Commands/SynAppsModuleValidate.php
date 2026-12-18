<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Console\Commands;

use Illuminate\Console\Command;
use VmEngine\Synapse\Services\Module\ModuleFinder;
use VmEngine\Synapse\Services\Module\ModuleManifestFixer;
use VmEngine\Synapse\Services\Module\ModuleValidator;

class SynAppsModuleValidate extends Command
{
    protected $signature = 'synapps:module:validate
        {id? : Module id; omit to validate every module}
        {--fix : Add "contract": 2 and remove builder-computed keys from module.json}
        {--path=* : Extra module directories to include}';

    protected $description = 'Validate module.json files against the module contract';

    public function handle(ModuleValidator $validator, ModuleManifestFixer $fixer): int
    {
        $paths = ModuleFinder::paths();
        foreach ((array) $this->option('path') as $dir) {
            $paths[] = rtrim((string) $dir, '/').'/module.json';
        }

        $failed = false;
        $seen = 0;

        $unique = [];
        foreach ($paths as $path) {
            if (is_file($path)) {
                $unique[(string) realpath($path)] ??= $path;
            }
        }

        foreach ($unique as $path) {
            if ($this->option('fix')) {
                $before = (string) file_get_contents($path);
                $after = $fixer->fix($before);
                if ($after !== $before) {
                    file_put_contents($path, $after);
                    $this->components->info("Fixed {$path}");
                }
            }

            $report = $validator->validate($path);

            if ($this->argument('id') !== null && $report->moduleId !== $this->argument('id')) {
                continue;
            }

            $seen++;
            $report->ok() ? $this->components->info("{$report->moduleId}: ok") : $this->components->error("{$report->moduleId}: {$path}");
            foreach ($report->errors as $finding) {
                $this->line("  error   {$finding['path']} {$finding['message']}");
            }
            foreach ($report->warnings as $finding) {
                $this->line("  warning {$finding['path']} {$finding['message']}");
            }
            if ($this->output->isVerbose()) {
                foreach ($report->notices as $finding) {
                    $this->line("  notice  {$finding['path']} {$finding['message']}");
                }
            }

            $failed = $failed || ! $report->ok();
        }

        if ($seen === 0) {
            $this->components->warn('No module.json found.');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
