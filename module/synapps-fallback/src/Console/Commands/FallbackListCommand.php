<?php

declare(strict_types=1);

namespace VmEngine\SynFallback\Console\Commands;

use Illuminate\Console\Command;
use VmEngine\SynFallback\Models\FallbackRoute;

class FallbackListCommand extends Command
{
    protected $signature = 'synfallback:list
                            {--module= : Filter results by module ID}
                            {--active : Show only active routes}';

    protected $description = 'List all registered fallback routes';

    public function handle(): int
    {
        $query = FallbackRoute::query()->orderBy('module')->orderBy('slug');

        if ($module = $this->option('module')) {
            $query->where('module', $module);
        }

        if ($this->option('active')) {
            $query->where('is_active', true);
        }

        $routes = $query->get();

        if ($routes->isEmpty()) {
            $this->info('No fallback routes registered.');

            return self::SUCCESS;
        }

        $rows = $routes->map(fn (FallbackRoute $r) => [
            $r->slug,
            $r->handler,
            $r->handler_type,
            $r->module,
            $r->is_active ? '✓' : '✗',
        ]);

        $this->table(
            ['Slug', 'Handler', 'Type', 'Module', 'Active'],
            $rows->toArray()
        );

        $total = $routes->count();
        $active = $routes->where('is_active', true)->count();
        $inactive = $total - $active;

        $this->line("{$total} route(s) ({$active} active, {$inactive} inactive)");

        return self::SUCCESS;
    }
}
