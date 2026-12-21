<?php

use Alsbury\Blog\Actions\SavePost;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostImage;
use Alsbury\Blog\Support\PostMarkdownRenderer;
use Illuminate\Validation\ValidationException;
use Workbench\App\Models\User;

/**
 * An Image Block holding the given YAML settings.
 */
function imageBlock(string $settings): string
{
    return "Intro.\n\n```embed:image\n{$settings}\n```\n\nMore.";
}

function renderedImage(string $markdown): string
{
    return app(PostMarkdownRenderer::class)->render($markdown);
}

test('an Image Block renders its uploaded image as a responsive figure', function () {
    $image = PostImage::factory()->create(['width' => 1600, 'height' => 1200, 'widths' => [800, 1600]]);
    $html = renderedImage(imageBlock("url: {$image->url()}\nalt: The family on the bridge\ncaption: Golden hour"));

    expect($html)
        ->toContain('<figure class="post-image">')
        ->toContain('alt="The family on the bridge"')
        ->toContain('<figcaption>Golden hour</figcaption>')
        ->not->toContain('<pre>');
});

test('an invalid Image Block shows as code rather than breaking the page', function () {
    expect(renderedImage(imageBlock('caption: Missing a url')))
        ->toContain('<pre><code class="language-embed:image">')
        ->not->toContain('post-image');
});

test('a bare image fence stays a standard code block', function () {
    $image = PostImage::factory()->create();

    expect(renderedImage("```image\nurl: {$image->url()}\nalt: The bridge\n```"))
        ->toContain('<pre><code class="language-image">')
        ->not->toContain('post-image');
});

test('saving a Post with an invalid Image Block is refused with what to fix', function () {
    $actor = User::factory()->staff()->create();

    try {
        app(SavePost::class)->handle($actor, null, ['title' => 'Photos', 'body' => imageBlock('alt: Missing a url')]);
        $this->fail('The save was not refused.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['body' => ['Image block 1: it needs a url.']]);
    }

    expect(Post::count())->toBe(0);
});

test('every Image Block url must be uploaded to the Blog', function () {
    $actor = User::factory()->staff()->create();

    expect(fn () => app(SavePost::class)->handle($actor, null, [
        'title' => 'Photos',
        'body' => imageBlock("url: https://example.com/photo.jpg\nalt: Elsewhere"),
    ]))->toThrow(ValidationException::class, 'Inline images must be uploaded to the Blog: https://example.com/photo.jpg');
});

test('a valid Image Block saves and claims its image for the Post', function () {
    $actor = User::factory()->staff()->create();
    $image = PostImage::factory()->create();
    $body = imageBlock("url: {$image->url()}\nalt: The bridge");

    $post = app(SavePost::class)->handle($actor, null, ['title' => 'Photos', 'body' => $body]);

    expect($post->fresh()->body)->toBe($body)
        ->and($image->fresh()->post_id)->toBe($post->id);
});

test('an Image Block without alt text blocks publishing', function () {
    $actor = User::factory()->staff()->create();
    $image = PostImage::factory()->create();
    $post = app(SavePost::class)->handle($actor, null, [
        'title' => 'Photos',
        'excerpt' => 'A photo.',
        'body' => imageBlock("url: {$image->url()}"),
    ]);

    expect(app(SavePost::class)->publishProblems($post))
        ->toBe([['field' => 'body', 'message' => '1 inline image is missing alt text.']]);
});
