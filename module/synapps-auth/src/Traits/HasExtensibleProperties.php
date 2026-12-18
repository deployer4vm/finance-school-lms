<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use Livewire\Exceptions\PropertyNotFoundException;
use VmEngine\SynAuth\Facades\SynAuthExtension;

/**
 * HasExtensibleProperties Trait
 *
 * Allows Livewire components to handle dynamic properties from extension fields.
 * Enables modules to add custom fields to forms without modifying core components.
 */
trait HasExtensibleProperties
{
    /**
     * Extension field values. Public so Livewire binds and keeps them between
     * requests — form hooks bind `wire:model="extensionData.<field>"`.
     *
     * @var array<string, mixed>
     */
    public array $extensionData = [];

    /**
     * Extension validation rules for this component, keyed under extensionData.
     *
     * @return array<string, mixed>
     */
    protected function extensionRules(): array
    {
        $rules = [];

        foreach (SynAuthExtension::getValidationRules(static::class) as $field => $rule) {
            $rules['extensionData.'.$field] = $rule;
        }

        return $rules;
    }

    /**
     * Extension validation messages, re-keyed like extensionRules().
     *
     * @return array<string, string>
     */
    protected function extensionMessages(): array
    {
        $messages = [];

        foreach (SynAuthExtension::getValidationMessages(static::class) as $key => $message) {
            $messages['extensionData.'.$key] = $message;
        }

        return $messages;
    }

    /**
     * Get a dynamic property value.
     * Intercepts access to extension fields.
     *
     * @param  string  $property
     * @return mixed
     */
    public function __get($property)
    {
        // Check if this is an extension field
        if (SynAuthExtension::hasField($property)) {
            return $this->extensionData[$property] ?? null;
        }

        // Fall back to parent behavior for non-extension properties
        return parent::__get($property);
    }

    /**
     * Set a dynamic property value.
     * Intercepts assignment to extension fields.
     *
     * @param  string  $property
     * @param  mixed  $value
     * @return void
     */
    public function __set($property, $value)
    {
        // Check if this is an extension field
        if (SynAuthExtension::hasField($property)) {
            $this->extensionData[$property] = $value;

            return;
        }

        // Livewire\Component has no __set(), so mirror its __get() behavior
        throw new PropertyNotFoundException($property, $this->getName());
    }

    /**
     * Load extension data from a model.
     * Call this in mount() or when loading a model for editing.
     *
     * @param  mixed  $model  The User model instance
     */
    protected function loadExtensionData($model): void
    {
        $fields = SynAuthExtension::getFields();

        foreach ($fields as $field => $config) {
            if (isset($model->{$field})) {
                $this->extensionData[$field] = $model->{$field};
            }
        }
    }

    /**
     * Get extension data for saving.
     * Call this when building the data array for create/update.
     *
     * @return array<string, mixed>
     */
    protected function getExtensionData(): array
    {
        return collect($this->extensionData)
            ->filter(fn ($value, $key) => SynAuthExtension::hasField($key))
            ->map(fn ($value) => $value === '' ? null : $value)
            ->toArray();
    }

    /**
     * Clear all extension data.
     * Useful for resetting the form.
     */
    protected function clearExtensionData(): void
    {
        $this->extensionData = [];
    }

    /**
     * Check if an extension field has a value.
     */
    protected function hasExtensionValue(string $field): bool
    {
        return isset($this->extensionData[$field]) && ! empty($this->extensionData[$field]);
    }

    /**
     * Set an extension field value.
     *
     * @param  mixed  $value
     */
    protected function setExtensionValue(string $field, $value): void
    {
        if (SynAuthExtension::hasField($field)) {
            $this->extensionData[$field] = $value;
        }
    }

    /**
     * Get an extension field value.
     *
     * @param  mixed  $default
     * @return mixed
     */
    protected function getExtensionValue(string $field, $default = null)
    {
        return $this->extensionData[$field] ?? $default;
    }
}
