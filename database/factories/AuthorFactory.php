<?php

namespace Alsbury\Blog\Database\Factories;

use Alsbury\Blog\Blog;
use Alsbury\Blog\Models\Author;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Author>
 */
class AuthorFactory extends Factory
{
    /**
     * @var class-string<Author>
     */
    protected $model = Author::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => Factory::factoryForModel(Blog::userModel()),
            'display_name' => fake()->name(),
            'job_title' => fake()->jobTitle(),
            'bio' => fake()->sentence(20),
            'linkedin_url' => null,
            'website_url' => null,
            'github_url' => null,
        ];
    }
}
