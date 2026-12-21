<?php

use Alsbury\Blog\Mcp\BlogServer;
use Alsbury\Blog\Mcp\Tools\CreatePostTool;
use Alsbury\Blog\Mcp\Tools\FindPostsTool;
use Alsbury\Blog\Models\Post;
use Workbench\App\Models\User;

test('an Agent can find Posts through the standalone Blog server', function () {
    Post::factory()->published()->create(['title' => 'Closing the books']);
    Post::factory()->published()->create(['title' => 'Hiring a bookkeeper']);

    BlogServer::actingAs(User::factory()->staff()->create())
        ->tool(FindPostsTool::class, ['query' => 'closing'])
        ->assertOk()
        ->assertSee('Closing the books')
        ->assertDontSee('Hiring a bookkeeper');
});

test('an Agent can create a Draft', function () {
    $user = User::factory()->staff()->create();

    BlogServer::actingAs($user)
        ->tool(CreatePostTool::class, ['title' => 'Agent draft', 'body' => 'Written by an agent.'])
        ->assertOk();

    expect(Post::sole())
        ->title->toBe('Agent draft')
        ->user_id->toBe($user->id)
        ->published_at->toBeNull();
});

test('the Blog tools are hidden from users without Blog permissions', function () {
    BlogServer::actingAs(User::factory()->create())
        ->tool(FindPostsTool::class, ['query' => 'anything'])
        ->assertHasErrors();
});
