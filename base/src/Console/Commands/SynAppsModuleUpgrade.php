<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Throwable;
use VmEngine\Synapse\Services\Module\ModuleLifecycleRunner;
use VmEngine\Synapse\Services\Module\ModuleRequirements;

class SynAppsModuleUpgrade extends Command
{
    protected $signature = 'synapps:module:upgrade
        {module? : Module id; omit for every module}
        {--pretend : List what would run without running it}
        {--adopt : Record the declared versions without running any hook}';

    protected $description = 'Run module install / upgrade hooks and record each module\'s installed version';

    public function handle(ModuleLifecycleRunner $runner): int
    {
        /** @var array<string, array<string, mixed>> $modules */
        $modules = (array) config('synapps.modules', []);
        $argument = $this->argument('module');
        $only = is_string($argument) ? $argument : null;

        if ($only !== null && ! isset($modules[$only])) {
            $this->components->error("Unknown module \"{$only}\".");

            return self::FAILURE;
        }

        $unmet = (new ModuleRequirements)->unmet($modules, ModuleRequirements::synapseVersion());
        foreach ($unmet as $message) {
            $this->components->error($message);
        }
        if ($unmet !== []) {
            return self::FAILURE;
        }

        if (! $this->option('pretend') && ! Schema::hasTable('synapse_modules')) {
            $this->components->error('The synapse_modules table is missing. Run php artisan migrate first.');

            return self::FAILURE;
        }

        $actions = array_values(array_filter($runner->plan($modules, $only), fn ($action) => $action->type !== 'none'));

        if ($actions === []) {
            $this->components->info('Every module is up to date.');

            return self::SUCCESS;
        }

        $this->table(['Module', 'Action', 'From', 'To'], array_map(fn ($a) => [$a->id, $a->type, $a->from ?? '-', $a->to], $actions));

        if ($this->option('pretend')) {
            return self::SUCCESS;
        }

        foreach ($actions as $action) {
            if ($action->type === 'downgrade') {
                $this->components->warn("{$action->id}: declared {$action->to} is older than the recorded {$action->from}; skipped.");

                continue;
            }

            try {
                $this->option('adopt') ? $runner->adopt($action) : $runner->run($action);
                $this->components->info("{$action->id}: {$action->type} to {$action->to} done.");
            } catch (Throwable $e) {
                $this->components->error("{$action->id}: {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
