<?php

declare(strict_types=1);
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Services\ActivityLogBuilder;

if (! function_exists('auth_user')) {
    /**
     * Get the currently authenticated user.
     */
    function auth_user(): ?User
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user;
    }
}

if (! function_exists('has_permission')) {
    /**
     * Check if the authenticated user has a specific permission.
     *
     * @param  string  $permission  Permission in format 'module.feature' or 'module.feature.sub_feature.action'
     */
    function has_permission(?string $permission): bool
    {
        if (! auth()->check()) {
            return false;
        }

        /** @var User $user */
        $user = auth()->user();

        return $user->can($permission);
    }
}

if (! function_exists('can_access')) {
    /**
     * Alias for has_permission() - more readable name.
     *
     * @param  string  $permission  Permission in format 'module.feature' or 'module.feature.sub_feature.action'
     */
    function can_access(?string $permission): bool
    {
        return has_permission($permission);
    }
}

if (! function_exists('has_role')) {
    /**
     * Check if the authenticated user has a specific role.
     *
     * @param  string|int  $role  Role slug or ID
     */
    function has_role(string|int $role): bool
    {
        if (! auth()->check()) {
            return false;
        }

        /** @var User $user */
        $user = auth()->user();

        return $user->hasRole((string) $role);
    }
}

if (! function_exists('is_dev')) {
    /**
     * Check if the authenticated user is a dev/superuser (role level 0).
     */
    function is_dev(): bool
    {
        if (! auth()->check()) {
            return false;
        }

        /** @var User $user */
        $user = auth()->user();

        return $user->isDev();
    }
}

if (! function_exists('is_admin')) {
    /**
     * Check if the authenticated user has the admin role.
     */
    function is_admin(): bool
    {
        return has_role('admin');
    }
}

if (! function_exists('user_can')) {
    /**
     * Alias for has_permission() - more Laravel-like syntax.
     *
     * @param  string  $permission  Permission in format 'module.feature'
     * @param  string  $action  Action to check (create, read, update, delete)
     */
    function user_can(string $permission, string $action = 'read'): bool
    {
        return has_permission("{$permission}.{$action}");
    }
}

if (! function_exists('backend_route')) {
    /**
     * Generate a URL for a backend route.
     *
     * @param  string  $name  The name of the route
     * @param  array<string, mixed>  $parameters  Route parameters
     * @param  bool  $absolute  Whether to generate an absolute URL
     */
    function backend_route(string $name, array $parameters = [], bool $absolute = true, bool $nameOnly = false): string
    {
        $backendNamePrefix = config('synapps.auth.routes.backend_name_prefix', 'backend');

        $routeName = $backendNamePrefix.'.'.$name;

        if ($nameOnly) {
            return $routeName;
        }

        return route($routeName, $parameters, $absolute);
    }
}

if (! function_exists('log_activity')) {
    /**
     * Start a fluent activity-log entry.
     *
     * Example: log_activity()->module('user')->feature('profile')->action('update')->metaBefore($old)->metaAfter($new)->log();
     */
    function log_activity(): ActivityLogBuilder
    {
        return new ActivityLogBuilder;
    }
}
