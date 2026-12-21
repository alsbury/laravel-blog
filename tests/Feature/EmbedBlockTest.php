<?php

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Support\PostMarkdownRenderer;
use Inertia\Testing\AssertableInertia;

/**
 * A body with an Embed Block holding the given HTML.
 */
function embedBlock(string $html): string
{
    return "Intro.\n\n```embed\n{$html}\n```\n\nMore.";
}

function renderedEmbedBody(string $markdown): string
{
    return app(PostMarkdownRenderer::class)->render($markdown);
}

test('an Embed Block renders its HTML, scripts included, inside an inert template', function () {
    $embed = '<blockquote class="bluesky-embed"><p>Hello</p></blockquote>'."\n".'<script async src="https://embed.bsky.app/static/embed.js" charset="utf-8"></script>';

    expect(renderedEmbedBody(embedBlock($embed)))
        ->toContain('<div class="html-embed"><template data-html-embed>'.$embed.'</template></div>')
        ->not->toContain('<pre>')
        ->toContain('<p>Intro.</p>')
        ->toContain('<p>More.</p>');
});

test('an Embed Block keeps an iframe exactly as given', function () {
    $iframe = '<iframe src="https://open.spotify.com/embed/episode/abc" width="100%" height="152" frameborder="0" allow="encrypted-media" loading="lazy"></iframe>';

    expect(renderedEmbedBody(embedBlock($iframe)))->toContain("<template data-html-embed>{$iframe}</template>");
});

test('raw HTML outside an Embed Block is still stripped', function () {
    expect(renderedEmbedBody("Intro.\n\n<script>alert(1)</script>\n\n<iframe src=\"https://example.com\"></iframe>"))
        ->not->toContain('<script')
        ->not->toContain('<iframe');
});

test('an html code block still shows as code', function () {
    expect(renderedEmbedBody("```html\n<b>bold</b>\n```"))
        ->toContain('<pre><code class="language-html">&lt;b&gt;bold&lt;/b&gt;')
        ->not->toContain('html-embed');
});

test('an empty Embed Block shows as an empty code block', function () {
    expect(renderedEmbedBody("```embed\n```"))
        ->toContain('<pre><code class="language-embed">')
        ->not->toContain('html-embed');
});

test('a Published Post carries its Embed Block to the page', function () {
    $post = Post::factory()->published()->create(['body' => embedBlock('<div id="map-embed">Map</div>')]);

    $this->get(route('blog.show', $post->slug))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('post.html', fn (string $html): bool => str_contains($html, '<template data-html-embed><div id="map-embed">Map</div></template>')));
});
