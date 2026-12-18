<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use VmEngine\SynAuth\Models\Role;
use VmEngine\SynAuth\Models\RolePermission;

/**
 * @extends Factory<RolePermission>
 */
class RolePermissionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = RolePermission::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => Role::factory(),
            'module_slug' => fake()->word(),
            'feature_slug' => fake()->word(),
            'sub_feature_slug' => null,
            'condition' => null,
            'can_create' => fake()->boolean(),
            'can_read' => fake()->boolean(),
            'can_update' => fake()->boolean(),
            'can_delete' => fake()->boolean(),
        ];
    }

    /**
     * Indicate full CRUD permissions.
     */
    public function fullCrud(): static
    {
        return $this->state(fn (array $attributes) => [
            'can_create' => true,
            'can_read' => true,
            'can_update' => true,
            'can_delete' => true,
        ]);
    }

    /**
     * Indicate read-only permission.
     */
    public function readOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'can_create' => false,
            'can_read' => true,
            'can_update' => false,
            'can_delete' => false,
        ]);
    }

    /**
     * Indicate create and read permissions only.
     */
    public function createRead(): static
    {
        return $this->state(fn (array $attributes) => [
            'can_create' => true,
            'can_read' => true,
            'can_update' => false,
            'can_delete' => false,
        ]);
    }

    /**
     * Indicate read and update permissions only.
     */
    public function readUpdate(): static
    {
        return $this->state(fn (array $attributes) => [
            'can_create' => false,
            'can_read' => true,
            'can_update' => true,
            'can_delete' => false,
        ]);
    }

    /**
     * Set specific module and feature.
     */
    public function forModule(string $module, string $feature, ?string $subFeature = null): static
    {
        return $this->state(fn (array $attributes) => [
            'module_slug' => $module,
            'feature_slug' => $feature,
            'sub_feature_slug' => $subFeature,
        ]);
    }

    /**
     * Set specific role.
     */
    public function forRole(int|Role $roleId): static
    {
        return $this->state(fn (array $attributes) => [
            'role_id' => $roleId instanceof Role ? $roleId->id : $roleId,
        ]);
    }

    /**
     * Attach a condition tree that must pass for this row to count.
     *
     * @param  array<array-key, mixed>  $condition
     */
    public function withCondition(array $condition): static
    {
        return $this->state(fn (array $attributes) => ['condition' => $condition]);
    }

    /**
     * Set specific actions.
     */
    public function withActions(array $actions): static
    {
        return $this->state(fn (array $attributes) => [
            'can_create' => in_array('create', $actions),
            'can_read' => in_array('read', $actions),
            'can_update' => in_array('update', $actions),
            'can_delete' => in_array('delete', $actions),
        ]);
    }
}
