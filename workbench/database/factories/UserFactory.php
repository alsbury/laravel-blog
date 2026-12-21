<?php

namespace Workbench\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Workbench\App\Models\User;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
            'permissions' => [],
        ];
    }

    /**
     * A Staff User who may do everything on the Blog.
     */
    public function staff(): static
    {
        return $this->state(fn (): array => [
            'permissions' => ['write posts', 'publish posts', 'delete posts', 'force delete posts', 'manage tags'],
        ]);
    }
}
