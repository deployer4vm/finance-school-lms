<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Facades;

use Illuminate\Support\Facades\Facade;
use VmEngine\SynAuth\Services\ExtensionManager;

/**
 * SynAuth Extension Facade
 *
 * Provides a clean API for accessing the ExtensionManager service.
 *
 * @method static void registerField(string $name, array<string, mixed> $config)
 * @method static void registerFormHook(string $formClass, \Closure $callback)
 * @method static void registerValidation(string $formClass, array<string, mixed> $rules, array<string, string> $messages = [])
 * @method static void registerModelTrait(string $trait)
 * @method static void overrideComponent(string $original, string $replacement)
 * @method static \Illuminate\Support\Collection<string, mixed> getFields()
 * @method static list<string> getFillableFields()
 * @method static array<string, string> getFieldCasts()
 * @method static list<string> getHiddenFields()
 * @method static array<string, mixed> getFormHooks(string $formClass)
 * @method static array<string, mixed> getValidationRules(string $formClass)
 * @method static array<string, string> getValidationMessages(string $formClass)
 * @method static list<string> getModelTraits()
 * @method static string|null getComponentOverride(string $original)
 * @method static bool hasField(string $field)
 *
 * @see ExtensionManager
 */
class SynAuthExtension extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'synauth.extension';
    }
}
