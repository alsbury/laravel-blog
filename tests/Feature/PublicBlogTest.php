<?php

use Alsbury\Blog\Models\Post;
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
            ->has('blogRoutes'));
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
