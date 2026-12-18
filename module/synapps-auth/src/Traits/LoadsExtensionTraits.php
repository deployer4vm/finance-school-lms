<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use VmEngine\SynAuth\Facades\SynAuthExtension;

/**
 * LoadsExtensionTraits Trait
 *
 * Dynamically loads traits registered by modules into the User model.
 * Allows modules to add relationships, methods, and behavior to the User model.
 */
trait LoadsExtensionTraits
{
    /**
     * Boot the LoadsExtensionTraits trait.
     * This is called automatically by Laravel when the model class is booted.
     */
    protected static function bootLoadsExtensionTraits(): void
    {
        // Get all registered traits from the extension manager
        $traits = SynAuthExtension::getModelTraits();

        foreach ($traits as $trait) {
            // Check if the trait has a boot method
            // Laravel convention: bootTraitName() method
            $bootMethod = 'boot'.class_basename($trait);

            // If the trait has a boot method, call it
            if (method_exists(static::class, $bootMethod)) {
                /** @var callable(): mixed $bootCallback */
                $bootCallback = [static::class, $bootMethod];

                forward_static_call($bootCallback);
            }

            // Also check for initialize method
            // Laravel convention: initializeTraitName() method
            $initializeMethod = 'initialize'.class_basename($trait);

            if (method_exists(static::class, $initializeMethod)) {
                // Initialize methods are called per instance, not statically
                // They will be automatically called by Laravel when model is instantiated
            }
        }
    }

    /**
     * Get all traits used by this class, including extension traits.
     *
     * @return array<int|string, string>
     */
    public static function getAllTraits(): array
    {
        $traits = class_uses_recursive(static::class);
        $extensionTraits = SynAuthExtension::getModelTraits();

        return array_merge($traits, $extensionTraits);
    }
}
