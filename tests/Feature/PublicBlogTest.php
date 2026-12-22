<?php

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostImage;
use Alsbury\Blog\Support\ResponsiveImageRenderer;
use Inertia\Testing\AssertableInertia;

test('the Blog index lists Published Posts only', function () {
    $published = Post::factory()->published()->create(['title' => 'Closing the books']);
    Post::factory()->draft()->create(['title' => 'Unfinished thoughts']);
    Post::factory()->scheduled(now()->addWeek())->create(['title' => 'Coming soon']);

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('blog::site/index')
            ->has('posts.data', 1)
            ->where('posts.data.0.slug', $published->slug)
            ->where('posts.data.0.featuredImage', null)
            ->where('posts.data.0.featured', false)
            ->has('blogRoutes'));
});

test('the Blog index includes whether a Post is featured', function () {
    $post = Post::factory()->published()->featured()->create();

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('blog::site/index')
            ->where('posts.data.0.slug', $post->slug)
            ->where('posts.data.0.featured', true));
});

test('the newest Published featured Post is the latest featured Post', function () {
    Post::factory()->published(now()->subDays(3))->featured()->create(['title' => 'Older featured']);
    $newest = Post::factory()->published(now()->subDay())->featured()->create(['title' => 'Newer featured']);
    Post::factory()->published()->create(['title' => 'Not featured']);
    Post::factory()->draft()->featured()->create(['title' => 'Draft featured']);
    Post::factory()->scheduled(now()->addWeek())->featured()->create(['title' => 'Scheduled featured']);

    expect(Post::latestFeatured()?->is($newest))->toBeTrue();
});

test('there is no latest featured Post when none is Published and featured', function () {
    Post::factory()->published()->create();
    Post::factory()->draft()->featured()->create();

    expect(Post::latestFeatured())->toBeNull();
});

test('the Blog index includes a Post featured image on listing cards', function () {
    $image = PostImage::factory()->create();
    $post = Post::factory()->published()->create([
        'featured_image_id' => $image->id,
        'featured_image_alt' => 'Family on the bridge',
    ]);

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('blog::site/index')
            ->where('posts.data.0.slug', $post->slug)
            ->where('posts.data.0.featuredImage.url', $image->url($image->defaultWidth()))
            ->where('posts.data.0.featuredImage.srcset', $image->srcset())
            ->where('posts.data.0.featuredImage.sizes', ResponsiveImageRenderer::SIZES)
            ->where('posts.data.0.featuredImage.alt', 'Family on the bridge'));
});

test('a Published Post is shown by its Slug', function () {
    $post = Post::factory()->published()->create(['body' => 'Hello **world**.']);

    $this->get(route('blog.show', $post->slug))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('blog::site/show')
            ->where('post.slug', $post->slug));
});

test('a Draft is not shown to the public', function () {
    $post = Post::factory()->draft()->create();

    $this->get(route('blog.show', $post->slug))->assertNotFound();
});

test('the Blog is hidden while it is not public', function () {
    config(['blog.public' => false]);

    $this->get(route('blog.index'))->assertNotFound();
});
