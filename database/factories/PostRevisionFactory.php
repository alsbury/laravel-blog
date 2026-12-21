<?php

namespace Alsbury\Blog\Database\Factories;

use Alsbury\Blog\Blog;
use Alsbury\Blog\Enums\RevisionSource;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PostRevision>
 */
class PostRevisionFactory extends Factory
{
    /**
     * @var class-string<PostRevision>
     */
    protected $model = PostRevision::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(4);

        return [
            'post_id' => Post::factory(),
            'user_id' => Factory::factoryForModel(Blog::userModel()),
            'agent_connection_id' => null,
            'source' => RevisionSource::Edited,
            'restored_from_revision_id' => null,
            'title' => $title,
            'slug' => str($title)->slug()->value(),
            'excerpt' => fake()->sentence(),
            'body' => fake()->paragraphs(2, true),
            'meta_description' => null,
            'canonical_url' => null,
            'featured_image_id' => null,
            'featured_image_alt' => null,
            'social_image_id' => null,
            'social_image_alt' => null,
            'tags' => [],
        ];
    }
}
