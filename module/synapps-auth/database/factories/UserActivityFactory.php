<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use VmEngine\SynAuth\Models\User;
use VmEngine\SynAuth\Models\UserActivity;

/**
 * @extends Factory<UserActivity>
 */
class UserActivityFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Model>
     */
    protected $model = UserActivity::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $actions = ['created', 'updated', 'deleted', 'viewed', 'logged_in', 'logged_out'];
        $modules = ['auth', 'blog', 'users', 'settings'];
        $features = ['posts', 'users', 'roles', 'permissions'];

        return [
            'user_id' => User::factory(),
            'action' => fake()->randomElement($actions),
            'module' => fake()->randomElement($modules),
            'feature' => fake()->randomElement($features),
            'description' => fake()->sentence(),
            'metadata' => [
                'item_id' => fake()->numberBetween(1, 100),
                'changes' => fake()->words(3),
            ],
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    /**
     * Set specific user.
     */
    public function forUser(int $userId): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $userId,
        ]);
    }

    /**
     * Set specific module and feature.
     */
    public function forModuleFeature(string $module, string $feature): static
    {
        return $this->state(fn (array $attributes) => [
            'module' => $module,
            'feature' => $feature,
        ]);
    }

    /**
     * Set specific action.
     */
    public function withAction(string $action): static
    {
        return $this->state(fn (array $attributes) => [
            'action' => $action,
        ]);
    }

    /**
     * Login activity.
     */
    public function login(): static
    {
        return $this->state(fn (array $attributes) => [
            'action' => 'logged_in',
            'module' => 'auth',
            'feature' => 'login',
            'description' => 'User logged in successfully',
        ]);
    }

    /**
     * Logout activity.
     */
    public function logout(): static
    {
        return $this->state(fn (array $attributes) => [
            'action' => 'logged_out',
            'module' => 'auth',
            'feature' => 'logout',
            'description' => 'User logged out',
        ]);
    }
}
