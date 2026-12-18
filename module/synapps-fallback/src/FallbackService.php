<?php

declare(strict_types=1);

namespace VmEngine\SynFallback;

use Illuminate\Support\Facades\Cache;
use VmEngine\SynFallback\Models\FallbackRoute;

class FallbackService
{
    /**
     * Register (or update) a fallback route for the given slug.
     *
     * @param  array<string, mixed>  $params
     */
    public function register(
        string $slug,
        string $handler,
        string $module,
        array $params = [],
        string $handlerType = 'livewire',
    ): FallbackRoute {
        $fallback = FallbackRoute::updateOrCreate(
            ['slug' => $slug],
            [
                'handler' => $handler,
                'handler_type' => $handlerType,
                'module' => $module,
                'params' => empty($params) ? null : $params,
                'is_active' => true,
            ]
        );

        $this->clearCache($slug);

        return $fallback;
    }

    /**
     * Remove a fallback route by slug. Returns true if deleted, false if not found.
     */
    public function forget(string $slug): bool
    {
        $deleted = FallbackRoute::where('slug', $slug)->delete();

        if ($deleted) {
            $this->clearCache($slug);
        }

        return (bool) $deleted;
    }

    /**
     * Check whether a fallback route exists for the given slug.
     */
    public function exists(string $slug): bool
    {
        return FallbackRoute::where('slug', $slug)->exists();
    }

    /**
     * Bulk-register multiple fallback routes.
     *
     * @param  array<int, array{slug: string, handler: string, module: string, params?: array<string, mixed>, handler_type?: string}>  $entries
     */
    public function registerMany(array $entries): void
    {
        foreach ($entries as $entry) {
            $this->register(
                slug: $entry['slug'],
                handler: $entry['handler'],
                module: $entry['module'],
                params: $entry['params'] ?? [],
                handlerType: $entry['handler_type'] ?? 'livewire',
            );
        }
    }

    /**
     * Remove the cache entry for the given slug.
     */
    public function clearCache(string $slug): void
    {
        Cache::forget("synfallback:slug:{$slug}");
    }

    /**
     * Whether locale-prefixed URLs are enabled (Synapse `synapps.apps.multi_language`).
     */
    public function isMultiLanguage(): bool
    {
        return (bool) config('synapps.apps.multi_language', false);
    }

    /**
     * Split a leading enabled-locale segment off a path.
     *
     * Returns [locale, slug]; locale is null when multi-language is off or the
     * first segment is not an enabled language (the whole path is the slug).
     *
     * @return array{0: string|null, 1: string}
     */
    public function splitLocale(string $path): array
    {
        $path = trim($path, '/');

        if (! $this->isMultiLanguage()) {
            return [null, $path];
        }

        [$first, $rest] = array_pad(explode('/', $path, 2), 2, '');

        if (in_array($first, (array) config('synapps.apps.enabled_languages', []), true)) {
            return [$first, $rest];
        }

        return [null, $path];
    }

    /**
     * Build the public URL for a fallback slug, locale-prefixed when multi-language is on.
     */
    public function url(string $slug, ?string $locale = null): string
    {
        $slug = trim($slug, '/');

        if (! $this->isMultiLanguage()) {
            return url($slug);
        }

        return url(trim(($locale ?? app()->getLocale()).'/'.$slug, '/'));
    }
}
