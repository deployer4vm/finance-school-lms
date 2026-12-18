<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\Module;

use Composer\Semver\Comparator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use VmEngine\Synapse\Contracts\ModuleLifecycle;
use VmEngine\Synapse\Models\SynapseModule;

final class ModuleLifecycleRunner
{
    /**
     * @param  array<string, array<string, mixed>>  $modules  module id => manifest
     * @return list<ModuleAction>
     */
    public function plan(array $modules, ?string $only = null): array
    {
        $recorded = Schema::hasTable('synapse_modules') ? SynapseModule::query()->pluck('version', 'module')->all() : [];
        $actions = [];

        foreach ($modules as $id => $manifest) {
            if ($only !== null && $only !== $id) {
                continue;
            }

            $to = (string) ($manifest['version'] ?? '0.0.0');
            $from = isset($recorded[$id]) ? (string) $recorded[$id] : null;
            $type = match (true) {
                $from === null => 'install',
                Comparator::greaterThan($to, $from) => 'upgrade',
                Comparator::lessThan($to, $from) => 'downgrade',
                default => 'none',
            };

            $actions[] = new ModuleAction((string) $id, $type, $from, $to, isset($manifest['lifecycle']) ? (string) $manifest['lifecycle'] : null);
        }

        return $actions;
    }

    /** Runs the hook (if any) and records the version, atomically; a failing hook records nothing. */
    public function run(ModuleAction $action): void
    {
        if (in_array($action->type, ['none', 'downgrade'], true)) {
            return;
        }

        DB::transaction(function () use ($action): void {
            if ($action->lifecycle !== null) {
                $hooks = $this->resolve($action->lifecycle);
                $action->type === 'install' ? $hooks->install() : $hooks->upgrade((string) $action->from, $action->to);
            }

            $this->record($action);
        });
    }

    /** Records the declared version without running any hook (existing deployments adopting the contract). */
    public function adopt(ModuleAction $action): void
    {
        $this->record($action);
    }

    public function uninstall(string $id, ?string $lifecycle): void
    {
        if ($lifecycle !== null) {
            $this->resolve($lifecycle)->uninstall();
        }

        if (Schema::hasTable('synapse_modules')) {
            SynapseModule::query()->where('module', $id)->delete();
        }
    }

    private function record(ModuleAction $action): void
    {
        SynapseModule::query()->updateOrCreate(['module' => $action->id], ['version' => $action->to]);
    }

    private function resolve(string $class): ModuleLifecycle
    {
        $instance = app($class);

        if (! $instance instanceof ModuleLifecycle) {
            throw new InvalidArgumentException("{$class} must implement ".ModuleLifecycle::class);
        }

        return $instance;
    }
}
