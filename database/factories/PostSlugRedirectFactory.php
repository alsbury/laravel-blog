<?php

namespace Alsbury\Blog\Database\Factories;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostSlugRedirect;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostSlugRedirect>
 */
class PostSlugRedirectFactory extends Factory
{
    /**
     * @var class-string<PostSlugRedirect>
     */
    protected $model = PostSlugRedirect::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'old_slug' => fake()->unique()->slug(3),
            'post_id' => Post::factory()->published(),
        ];
    }
}
