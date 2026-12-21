<?php

namespace Alsbury\Blog\Support;

use InvalidArgumentException;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Renderer\Block\FencedCodeRenderer;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Routes every fenced code block. Namespaced embeds (`embed:html`,
 * `embed:video`, `embed:image`, `embed:gallery`) are checked first. Any
 * other fence then walks a registered ordered list of checkers, and
 * anything still unmatched stays a standard Markdown code block so a
 * language tag such as `php` is never consumed as an embed.
 */
final class FencedBlockDispatcher implements NodeRendererInterface
{
    public const string PREFIX = 'embed:';

    private readonly FencedCodeRenderer $code;

    /**
     * @param  array<string, EmbedBlockHandler>  $embeds
     * @param  list<FencedBlockChecker>  $checkers
     */
    public function __construct(
        private array $embeds,
        private array $checkers = [],
    ) {
        $this->code = new FencedCodeRenderer;
    }

    public static function language(FencedCode $node): string
    {
        return $node->getInfoWords()[0] ?? '';
    }

    public static function embedType(string $language): ?string
    {
        if (! str_starts_with($language, self::PREFIX)) {
            return null;
        }

        $type = substr($language, strlen(self::PREFIX));

        return $type !== '' ? $type : null;
    }

    public static function isEmbed(Node $node, string $type): bool
    {
        return $node instanceof FencedCode && self::language($node) === self::PREFIX.$type;
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): \Stringable|string
    {
        if (! $node instanceof FencedCode) {
            throw new InvalidArgumentException('Expected a fenced code node, got '.$node::class.'.');
        }

        $language = self::language($node);
        $type = self::embedType($language);

        if ($type !== null) {
            $rendered = ($this->embeds[$type] ?? null)?->render($node, $childRenderer);

            return $rendered ?? $this->code->render($node, $childRenderer);
        }

        foreach ($this->checkers as $checker) {
            $rendered = $checker->render($node, $language, $childRenderer);

            if ($rendered !== null) {
                return $rendered;
            }
        }

        return $this->code->render($node, $childRenderer);
    }
}
