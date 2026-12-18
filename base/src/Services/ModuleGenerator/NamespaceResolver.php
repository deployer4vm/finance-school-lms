<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Services\ModuleGenerator;

use Illuminate\Support\Str;

class NamespaceResolver
{
    /**
     * Resolve namespace for directory-based modules
     * Pattern: SynApps\Modules\{ModuleName}\{ComponentType}
     */
    public function resolveDirectoryNamespace(string $moduleName, string $componentType = ''): string
    {
        $baseNamespace = 'SynApps\\Modules\\'.Str::studly($moduleName);

        if (empty($componentType)) {
            return $baseNamespace;
        }

        return $baseNamespace.'\\'.$componentType;
    }

    /**
     * Resolve namespace for package-based modules
     * Pattern: {Vendor}\{ModuleName}\{ComponentType}
     */
    public function resolvePackageNamespace(
        string $moduleName,
        string $componentType = '',
        string $vendor = 'VmEngine'
    ): string {
        $baseNamespace = $vendor.'\\'.Str::studly($moduleName);

        if (empty($componentType)) {
            return $baseNamespace;
        }

        return $baseNamespace.'\\'.$componentType;
    }

    /**
     * Resolve factory namespace
     * Pattern: SynDB\Modules\{ModuleName}\Factories (directory)
     * Pattern: {Vendor}\{ModuleName}\Factories (package)
     */
    public function resolveFactoryNamespace(
        string $moduleName,
        bool $isPackage = false,
        string $vendor = 'VmEngine'
    ): string {
        if ($isPackage) {
            return $this->resolvePackageNamespace($moduleName, 'Factories', $vendor);
        }

        return 'SynDB\\Modules\\'.Str::studly($moduleName).'\\Factories';
    }

    /**
     * Resolve seeder namespace
     * Pattern: SynDB\Modules\{ModuleName}\Seeders (directory)
     * Pattern: {Vendor}\{ModuleName}\Seeders (package)
     */
    public function resolveSeederNamespace(
        string $moduleName,
        bool $isPackage = false,
        string $vendor = 'VmEngine'
    ): string {
        if ($isPackage) {
            return $this->resolvePackageNamespace($moduleName, 'Seeders', $vendor);
        }

        return 'SynDB\\Modules\\'.Str::studly($moduleName).'\\Seeders';
    }

    /**
     * Get component subdirectory based on type
     * Maps component types to their subdirectories
     */
    public function getComponentSubdirectory(string $type): string
    {
        $map = [
            'model' => 'src/Models',
            'controller' => 'src/Http/Controllers',
            'livewire' => 'src/Livewire',
            'request' => 'src/Http/Requests',
            'middleware' => 'src/Http/Middleware',
            'event' => 'src/Events',
            'listener' => 'src/Listeners',
            'job' => 'src/Jobs',
            'provider' => 'src/Providers',
            'policy' => 'src/Policies',
            'notification' => 'src/Notifications',
            'mail' => 'src/Mail',
            'factory' => 'database/factories',
            'seeder' => 'database/seeders',
            'migration' => 'database/migrations',
            'test' => 'tests/Feature',
            // New component types
            'cast' => 'src/Casts',
            'channel' => 'src/Broadcasting',
            'command' => 'src/Console/Commands',
            'component' => 'src/View/Components',
            'component-view' => 'resources/views/components',
            'config' => 'config',
            'enum' => 'src/Enums',
            'interface' => 'src/Contracts',
            'job-middleware' => 'src/Jobs/Middleware',
            'observer' => 'src/Observers',
            'resource' => 'src/Http/Resources',
            'synapse-resource' => 'src/Resources',
            'rule' => 'src/Rules',
            'scope' => 'src/Models/Scopes',
            'trait' => 'src/Traits',
            'view' => 'resources/views',
            'class' => 'src',
            'exception' => 'src/Exceptions',
            'data' => 'src/Data',
        ];

        return $map[strtolower($type)] ?? '';
    }

    /**
     * Get component namespace segment based on type
     * Maps component types to their namespace segments
     */
    public function getComponentNamespace(string $type): string
    {
        $map = [
            'model' => 'Models',
            'controller' => 'Http\\Controllers',
            'livewire' => 'Livewire',
            'request' => 'Http\\Requests',
            'middleware' => 'Http\\Middleware',
            'event' => 'Events',
            'listener' => 'Listeners',
            'job' => 'Jobs',
            'provider' => 'Providers',
            'policy' => 'Policies',
            'notification' => 'Notifications',
            'mail' => 'Mail',
            // New component types
            'cast' => 'Casts',
            'channel' => 'Broadcasting',
            'command' => 'Console\\Commands',
            'component' => 'View\\Components',
            'enum' => 'Enums',
            'interface' => 'Contracts',
            'job-middleware' => 'Jobs\\Middleware',
            'observer' => 'Observers',
            'resource' => 'Http\\Resources',
            'synapse-resource' => 'Resources',
            'rule' => 'Rules',
            'scope' => 'Models\\Scopes',
            'trait' => 'Traits',
            'exception' => 'Exceptions',
            'data' => 'Data',
        ];

        return $map[strtolower($type)] ?? '';
    }

    /**
     * Convert module name to proper case formats
     *
     * @return array<string, string>
     */
    public function generateIdCases(string $name): array
    {
        return [
            'snake' => Str::snake($name),
            'pascal' => Str::studly($name),
            'slug' => Str::slug($name),
            'studly' => Str::camel($name),
        ];
    }

    /**
     * Generate class name from component name and type
     * Ensures proper suffixing (e.g., PostController, CreatePostRequest)
     * Handles subdirectories (e.g., Admin/PostController => Admin\PostController)
     */
    public function generateClassName(string $name, string $type): string
    {
        // Handle subdirectories: Admin/PostList => Admin\PostList
        $parts = explode('/', $name);
        $parts = array_map(fn ($part) => Str::studly($part), $parts);
        $name = implode('\\', $parts);

        // Check if name already has the suffix
        $suffixes = [
            'controller' => 'Controller',
            'request' => 'Request',
            'middleware' => 'Middleware',
            'event' => 'Event',
            'listener' => 'Listener',
            'job' => 'Job',
            'provider' => 'ServiceProvider',
            'policy' => 'Policy',
            'notification' => 'Notification',
            'mail' => 'Mail',
            'factory' => 'Factory',
            'seeder' => 'Seeder',
            // New component types
            'cast' => 'Cast',
            'channel' => 'Channel',
            'command' => 'Command',
            'observer' => 'Observer',
            'resource' => 'Resource',
            'synapse-resource' => 'Resource',
            'rule' => 'Rule',
            'scope' => 'Scope',
        ];

        $suffix = $suffixes[strtolower($type)] ?? '';

        if (empty($suffix)) {
            return $name;
        }

        // If name already ends with the suffix, return as-is
        if (Str::endsWith($name, $suffix)) {
            return $name;
        }

        return $name.$suffix;
    }

    /**
     * Generate table name from model name
     */
    public function generateTableName(string $modelName): string
    {
        return Str::snake(Str::pluralStudly($modelName));
    }

    /**
     * Extract vendor name from composer package name
     * e.g., "vm-engine/synmod-blog" => "VmEngine"
     */
    public function extractVendorFromPackageName(string $packageName): string
    {
        $parts = explode('/', $packageName);
        $vendorSlug = $parts[0];

        return Str::studly($vendorSlug);
    }

    /**
     * Extract module name from composer package name
     * e.g., "vm-engine/synmod-blog" => "Blog"
     */
    public function extractModuleFromPackageName(string $packageName): string
    {
        $parts = explode('/', $packageName);
        $moduleSlug = $parts[1] ?? 'Module';

        // Remove common prefixes
        $moduleSlug = preg_replace('/^(synmod-|synmodule-|synapps-)/', '', $moduleSlug);

        return Str::studly($moduleSlug);
    }
}
