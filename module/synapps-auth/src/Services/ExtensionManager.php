<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Services;

use Closure;
use Illuminate\Support\Collection;

/**
 * Extension Manager Service
 *
 * Central registry for managing all synapps-auth extensions.
 * Allows modules to extend the authentication system without modifying core files.
 */
class ExtensionManager
{
    /**
     * Registered custom fields
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $fields = [];

    /**
     * Form rendering hooks
     *
     * @var array<string, list<Closure>>
     */
    protected array $formHooks = [];

    /**
     * Validation rules per form class
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $validationRules = [];

    /**
     * Validation messages per form class
     *
     * @var array<string, array<string, string>>
     */
    protected array $validationMessages = [];

    /**
     * Registered model traits
     *
     * @var list<string>
     */
    protected array $modelTraits = [];

    /**
     * Component overrides
     *
     * @var array<string, string>
     */
    protected array $componentOverrides = [];

    /**
     * Register a custom field
     *
     * @param  string  $name  Field name
     * @param  array<string, mixed>  $config  Field configuration
     */
    public function registerField(string $name, array $config): void
    {
        $this->fields[$name] = array_merge([
            'type' => 'string',
            'length' => null,
            'nullable' => true,
            'default' => null,
            'fillable' => true,
            'hidden' => false,
            'cast' => null,
        ], $config);
    }

    /**
     * Register a form hook
     *
     * @param  string  $formClass  Livewire form class name
     * @param  Closure  $callback  Callback that returns HTML
     */
    public function registerFormHook(string $formClass, Closure $callback): void
    {
        if (! isset($this->formHooks[$formClass])) {
            $this->formHooks[$formClass] = [];
        }

        $this->formHooks[$formClass][] = $callback;
    }

    /**
     * Register validation rules for a form
     *
     * @param  string  $formClass  Livewire form class name
     * @param  array<string, mixed>  $rules  Validation rules
     * @param  array<string, string>  $messages  Optional custom validation messages
     */
    public function registerValidation(string $formClass, array $rules, array $messages = []): void
    {
        if (! isset($this->validationRules[$formClass])) {
            $this->validationRules[$formClass] = [];
        }

        $this->validationRules[$formClass] = array_merge(
            $this->validationRules[$formClass],
            $rules
        );

        // Register validation messages if provided
        if (! empty($messages)) {
            if (! isset($this->validationMessages[$formClass])) {
                $this->validationMessages[$formClass] = [];
            }

            $this->validationMessages[$formClass] = array_merge(
                $this->validationMessages[$formClass],
                $messages
            );
        }
    }

    /**
     * Register a model trait to be loaded dynamically
     *
     * @param  string  $trait  Fully qualified trait class name
     */
    public function registerModelTrait(string $trait): void
    {
        if (! in_array($trait, $this->modelTraits, true)) {
            $this->modelTraits[] = $trait;
        }
    }

    /**
     * Override a Livewire component
     *
     * @param  string  $original  Original component class
     * @param  string  $replacement  Replacement component class
     */
    public function overrideComponent(string $original, string $replacement): void
    {
        $this->componentOverrides[$original] = $replacement;
    }

    /**
     * Get all registered fields
     *
     * @return Collection<string, mixed>
     */
    public function getFields(): Collection
    {
        return collect($this->fields);
    }

    /**
     * Get fillable field names
     *
     * @return list<string>
     */
    public function getFillableFields(): array
    {
        /** @var list<string> */
        $fields = $this->getFields()
            ->filter(fn ($config) => $config['fillable'] === true)
            ->keys()
            ->toArray();

        return $fields;
    }

    /**
     * Get field casts configuration
     *
     * @return array<string, string>
     */
    public function getFieldCasts(): array
    {
        /** @var array<string, string> */
        $casts = $this->getFields()
            ->filter(fn ($config) => $config['cast'] !== null)
            ->mapWithKeys(fn ($config, $field) => [$field => $config['cast']])
            ->toArray();

        return $casts;
    }

    /**
     * Get hidden field names
     *
     * @return list<string>
     */
    public function getHiddenFields(): array
    {
        /** @var list<string> */
        $fields = $this->getFields()
            ->filter(fn ($config) => $config['hidden'] === true)
            ->keys()
            ->toArray();

        return $fields;
    }

    /**
     * Get form hooks for a specific form class
     *
     * @param  string  $formClass  Livewire form class name
     * @return list<Closure>
     */
    public function getFormHooks(string $formClass): array
    {
        return $this->formHooks[$formClass] ?? [];
    }

    /**
     * Get validation rules for a specific form class
     *
     * @param  string  $formClass  Livewire form class name
     * @return array<string, mixed>
     */
    public function getValidationRules(string $formClass): array
    {
        return $this->validationRules[$formClass] ?? [];
    }

    /**
     * Get validation messages for a specific form class
     *
     * @param  string  $formClass  Livewire form class name
     * @return array<string, string>
     */
    public function getValidationMessages(string $formClass): array
    {
        return $this->validationMessages[$formClass] ?? [];
    }

    /**
     * Get all registered model traits
     *
     * @return list<string>
     */
    public function getModelTraits(): array
    {
        return $this->modelTraits;
    }

    /**
     * Get component override for a given class
     *
     * @param  string  $original  Original component class
     * @return string|null Replacement class or null if no override
     */
    public function getComponentOverride(string $original): ?string
    {
        return $this->componentOverrides[$original] ?? null;
    }

    /**
     * Check if a field is registered
     *
     * @param  string  $field  Field name
     */
    public function hasField(string $field): bool
    {
        return isset($this->fields[$field]);
    }
}
