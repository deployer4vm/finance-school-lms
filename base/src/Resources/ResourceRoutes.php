<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Resources;

use Illuminate\Support\Facades\Route;
use VmEngine\Synapse\Livewire\ResourceForm;
use VmEngine\Synapse\Livewire\ResourceList;

/**
 * Registers the list, create and edit pages of a module's resources. Call it once from the
 * module's routes file (normally routes/web.backend.php): names, URLs and middleware come from
 * the surrounding group, so no backend prefix is ever written here.
 */
final class ResourceRoutes
{
    public static function register(string $module): void
    {
        foreach (app(ResourceRegistry::class)->forModule($module) as $resource) {
            $key = $resource::key();

            Route::livewire($key, ResourceList::class)->name("{$key}.index")->defaults('resource', $key);
            Route::livewire($key.'/create', ResourceForm::class)->name("{$key}.create")->defaults('resource', $key);
            Route::livewire($key.'/{record}/edit', ResourceForm::class)->name("{$key}.edit")->defaults('resource', $key);
        }
    }
}
