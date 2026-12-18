<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Contracts;

/**
 * Optional per-module hooks, named by "lifecycle" in module.json. All three must be idempotent.
 * Schema changes stay in Laravel migrations; hooks are for seed data and cleanup.
 */
interface ModuleLifecycle
{
    public function install(): void;

    public function upgrade(string $from, string $to): void;

    public function uninstall(): void;
}
