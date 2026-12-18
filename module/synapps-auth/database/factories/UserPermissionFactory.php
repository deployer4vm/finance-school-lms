<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use VmEngine\SynAuth\Enums\PermissionType;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserPermission;

/**
 * @extends Factory<UserPermission>
 */
class UserPermissionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<UserPermission>
     */
    protected $model = UserPermission::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => PermissionType::Allow,
            'module_slug' => fake()->word(),
            'feature_slug' => fake()->word(),
            'sub_feature_slug' => null,
            'expires_at' => null,
            'condition' => null,
            'can_create' => false,
            'can_read' => true,
            'can_update' => false,
            'can_delete' => false,
        ];
    }

    /**
     * Mark this permission row as a deny rule.
     */
    public function deny(): static
    {
        return $this->state(fn (array $attributes) => ['type' => PermissionType::Deny]);
    }

    /**
     * Mark this permission row as an allow rule (the default).
     */
    public function allow(): static
    {
        return $this->state(fn (array $attributes) => ['type' => PermissionType::Allow]);
    }

    /**
     * Set an explicit expiry timestamp.
     */
    public function expiresAt(\DateTimeInterface|string $when): static
    {
        return $this->state(fn (array $attributes) => ['expires_at' => $when]);
    }

    /**
     * Mark this permission as already expired (one hour in the past).
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => ['expires_at' => now()->subHour()]);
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
     * Set the owning user.
     */
    public function forUser(int|User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user instanceof User ? $user->id : $user,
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
     * Set specific actions.
     *
     * @param  array<int, string>  $actions
     */
    public function withActions(array $actions): static
    {
        return $this->state(fn (array $attributes) => [
            'can_create' => in_array('create', $actions, true),
            'can_read' => in_array('read', $actions, true),
            'can_update' => in_array('update', $actions, true),
            'can_delete' => in_array('delete', $actions, true),
        ]);
    }
}
