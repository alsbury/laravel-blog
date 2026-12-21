<?php

use Alsbury\Blog\Support\EmbedBlockHandler;
use Alsbury\Blog\Support\FencedBlockChecker;
use Alsbury\Blog\Support\FencedBlockDispatcher;
use Alsbury\Blog\Support\PostMarkdownRenderer;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\HtmlRenderer;

function renderedFence(string $markdown): string
{
    return app(PostMarkdownRenderer::class)->render($markdown);
}

test('a language-tagged fence stays a standard code block', function (string $language) {
    expect(renderedFence("```{$language}\ncode();\n```"))
        ->toContain("<pre><code class=\"language-{$language}\">code();")
        ->not->toContain('html-embed')
        ->not->toContain('video-embed')
        ->not->toContain('post-image')
        ->not->toContain('post-gallery');
})->with(['php', 'javascript', 'html', 'video', 'gallery', 'image', 'embed']);

test('an unknown embed type stays a standard code block', function () {
    expect(renderedFence("```embed:unknown\nhello\n```"))
        ->toContain('<pre><code class="language-embed:unknown">hello')
        ->not->toContain('html-embed');
});

test('a registered checker can claim a fence that is not an embed', function () {
    $environment = new Environment;
    $environment->addExtension(new CommonMarkCoreExtension);
    $environment->addRenderer(FencedCode::class, new FencedBlockDispatcher([], [
        new class implements FencedBlockChecker
        {
            public function render(FencedCode $node, string $language, ChildNodeRendererInterface $childRenderer): ?string
            {
                return $language === 'note' ? '<aside>'.$node->getLiteral().'</aside>' : null;
            }
        },
    ]), 10);

    $document = (new MarkdownParser($environment))->parse("```note\nRemember this.\n```");
    $html = (string) (new HtmlRenderer($environment))->renderDocument($document);

    expect($html)->toContain('<aside>Remember this.')
        ->and((string) (new HtmlRenderer($environment))->renderDocument(
            (new MarkdownParser($environment))->parse("```php\ncode();\n```"),
        ))->toContain('<pre><code class="language-php">code();');
});

test('prefixed embeds are checked before registered checkers', function () {
    $environment = new Environment;
    $environment->addExtension(new CommonMarkCoreExtension);
    $environment->addRenderer(FencedCode::class, new FencedBlockDispatcher(
        [
            'html' => new class implements EmbedBlockHandler
            {
                public function type(): string
                {
                    return 'html';
                }

                public function render(FencedCode $node, ChildNodeRendererInterface $childRenderer): string
                {
                    return '<div class="from-embed">'.$node->getLiteral().'</div>';
                }
            },
        ],
        [
            new class implements FencedBlockChecker
            {
                public function render(FencedCode $node, string $language, ChildNodeRendererInterface $childRenderer): string
                {
                    return '<div class="from-checker">'.$language.'</div>';
                }
            },
        ],
    ), 10);

    $html = (string) (new HtmlRenderer($environment))->renderDocument(
        (new MarkdownParser($environment))->parse("```embed:html\n<p>Hi</p>\n```"),
    );

    expect($html)->toContain('<div class="from-embed">')
        ->not->toContain('from-checker');
});
