<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use VmEngine\SynAuth\Models\Role;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = Role::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->jobTitle();

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'level' => fake()->numberBetween(5, 15),
            'based_on_id' => null,
            'description' => fake()->sentence(),
            'can_access_frontend' => true,
            'can_access_backend' => false,
        ];
    }

    /**
     * Indicate that this is the dev role.
     */
    public function dev(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Developer',
            'slug' => 'dev',
            'level' => 0,
            'based_on_id' => null,
            'description' => 'Developer/Superuser role with full access',
            'can_access_frontend' => true,
            'can_access_backend' => true,
        ]);
    }

    /**
     * Indicate that this is an admin role.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Administrator',
            'slug' => 'admin',
            'level' => 5,
            'based_on_id' => null,
            'description' => 'Administrator role with elevated privileges',
            'can_access_frontend' => true,
            'can_access_backend' => true,
        ]);
    }

    /**
     * Indicate that this is a user role.
     */
    public function user(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'User',
            'slug' => 'user',
            'level' => 10,
            'based_on_id' => null,
            'description' => 'Standard user role',
            'can_access_frontend' => true,
            'can_access_backend' => false,
        ]);
    }

    /**
     * Indicate that this role can only access the backend (not the frontend).
     */
    public function backendOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'can_access_frontend' => false,
            'can_access_backend' => true,
        ]);
    }

    /**
     * Indicate that this role can only access the frontend (not the backend).
     */
    public function frontendOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'can_access_frontend' => true,
            'can_access_backend' => false,
        ]);
    }

    /**
     * Indicate that this role is based on another role.
     */
    public function basedOn(int $roleId): static
    {
        return $this->state(fn (array $attributes) => [
            'based_on_id' => $roleId,
        ]);
    }

    /**
     * Set a specific level for the role.
     */
    public function level(int $level): static
    {
        return $this->state(fn (array $attributes) => [
            'level' => $level,
        ]);
    }
}
