<?php

use Alsbury\Blog\Models\Post;
use Inertia\Testing\AssertableInertia;
use Workbench\App\Models\User;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function postPayload(array $overrides = []): array
{
    return [
        'title' => 'Fixing month-end',
        'slug' => null,
        'excerpt' => null,
        'body' => 'Body text.',
        'meta_description' => null,
        'canonical_url' => null,
        'published_at' => null,
        ...$overrides,
    ];
}

test('guests are sent to log in', function () {
    $this->get(route('admin.posts.index'))->assertRedirect(route('login'));
});

test('users without Blog permissions are refused', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.posts.index'))
        ->assertForbidden();
});

test('Staff see the Posts list', function () {
    Post::factory()->count(2)->create();

    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.posts.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('blog::dashboard/posts/index')
            ->has('blogRoutes'));
});

test('Staff can save a Draft through the editor', function () {
    $user = User::factory()->staff()->create();

    $response = $this->actingAs($user)->post(route('admin.posts.store'), postPayload());

    $post = Post::sole();

    $response->assertRedirect(route('admin.posts.edit', $post));
    expect($post->title)->toBe('Fixing month-end')
        ->and($post->user_id)->toBe($user->id)
        ->and($post->published_at)->toBeNull()
        ->and($post->revisions()->count())->toBe(1);
});

test('Staff can mark a Post as featured through the editor', function () {
    $user = User::factory()->staff()->create();

    $response = $this->actingAs($user)->post(route('admin.posts.store'), postPayload(['featured' => true]));

    $post = Post::sole();

    $response->assertRedirect(route('admin.posts.edit', $post));
    expect($post->featured)->toBeTrue();
});

test('a writer without publish permission cannot publish', function () {
    $writer = User::factory()->create(['permissions' => ['write posts']]);

    $this->actingAs($writer)
        ->post(route('admin.posts.store'), postPayload(['published_at' => now()->format('Y-m-d\TH:i')]))
        ->assertForbidden();

    expect(Post::count())->toBe(0);
});

test('Staff see the Tags list', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get(route('admin.tags.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('blog::dashboard/tags/index'));
});
