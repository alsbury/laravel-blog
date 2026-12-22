<?php

namespace Alsbury\Blog\Database\Factories;

use Alsbury\Blog\Blog;
use Alsbury\Blog\Models\Post;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @var class-string<Post>
     */
    protected $model = Post::class;

    /**
     * Define the model's default state: a Published Post.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(5), '.');

        return [
            'user_id' => Blog::userFactory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'excerpt' => fake()->sentence(16),
            'body' => fake()->paragraphs(4, true),
            'published_at' => now()->subDays(fake()->numberBetween(1, 60)),
            'featured' => false,
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['featured' => true]);
    }

    public function published(?DateTimeInterface $at = null): static
    {
        return $this->state(fn (): array => ['published_at' => $at ?? now()->subDay()]);
    }

    public function scheduled(?DateTimeInterface $at = null): static
    {
        return $this->state(fn (): array => ['published_at' => $at ?? now()->addWeek()]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['published_at' => null]);
    }
}
