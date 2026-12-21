<?php

namespace Alsbury\Blog\Database\Factories;

use Alsbury\Blog\Models\PostImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @extends Factory<PostImage>
 */
class PostImageFactory extends Factory
{
    /**
     * @var class-string<PostImage>
     */
    protected $model = PostImage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'post_id' => null,
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'widths' => [400, 800],
        ];
    }

    /**
     * Put a placeholder file on the Blog media disk for every stored width.
     */
    public function withFiles(): static
    {
        return $this->afterCreating(function (PostImage $image): void {
            foreach ($image->widths as $width) {
                Storage::disk((string) config('blog.media.disk'))->put($image->path($width), 'x');
            }
        });
    }
}
