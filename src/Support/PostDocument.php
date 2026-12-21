<?php

namespace Alsbury\Blog\Support;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostSlugRedirect;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use League\CommonMark\Extension\FrontMatter\Data\SymfonyYamlFrontMatterParser;
use League\CommonMark\Extension\FrontMatter\Exception\InvalidFrontMatterException;
use League\CommonMark\Extension\FrontMatter\FrontMatterParser;
use Symfony\Component\Yaml\Yaml;

/**
 * The Post Document: a Post as Markdown with YAML front matter, the one
 * format every import and export uses.
 *
 * @phpstan-type PostDocumentFields array{title: string, slug: string, excerpt: string, meta_description: string, canonical_url: string, published_at: CarbonImmutable|null, tags: list<string>, featured_image: string, featured_image_alt: string, body: string}
 */
class PostDocument
{
    /**
     * The format of `published_at`, a wall-clock time in the Blog timezone.
     */
    public const string DOCUMENT_DATE_FORMAT = 'Y-m-d H:i';

    /**
     * The Post as a Post Document. Empty optional fields are left out.
     */
    public function render(Post $post): string
    {
        $fields = array_filter([
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'meta_description' => $post->meta_description,
            'canonical_url' => $post->canonical_url,
            'published_at' => BlogDate::local($post->published_at)?->format(self::DOCUMENT_DATE_FORMAT),
            'tags' => $post->tags->pluck('name')->values()->all(),
            'featured_image' => $post->featuredImage?->url($post->featuredImage->defaultWidth()),
            'featured_image_alt' => $post->featured_image_id === null ? null : $post->featured_image_alt,
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

        return "---\n".Yaml::dump($fields, 2, 2)."---\n\n".trim($post->body)."\n";
    }

    /**
     * A sample Post Document with every field filled in and explained. It
     * imports cleanly, with a publish date a week from now.
     */
    public function template(): string
    {
        return view('blog.post-template', [
            'publishedAt' => Date::now(BlogDate::timezone())->addWeek()->setTime(9, 0)->format(self::DOCUMENT_DATE_FORMAT),
            'timezone' => BlogDate::timezone(),
        ])->render();
    }

    /**
     * Read a Post Document. Values are taken as written, and a missing field
     * comes back empty; saving validates them. Without a `title`, a leading
     * "# Heading" becomes the title. The publish date comes back in UTC.
     *
     * @return PostDocumentFields
     *
     * @throws InvalidFrontMatterException
     */
    public function parse(string $markdown): array
    {
        $document = $this->frontMatterParser()->parse($this->repairFrontMatter($markdown));
        $frontMatter = $document->getFrontMatter();
        $fields = is_array($frontMatter) ? $frontMatter : [];

        $title = $this->text($fields['title'] ?? null);
        $body = trim($document->getContent());

        if ($title === '' && preg_match('/\A#[ \t]+(.+?)[ \t#]*(?:\R|\z)/', $body, $heading) === 1) {
            $title = trim($heading[1]);
            $body = trim(substr($body, strlen($heading[0])));
        }

        return [
            'title' => $title,
            'slug' => $this->text($fields['slug'] ?? null),
            'excerpt' => $this->text($fields['excerpt'] ?? null),
            'meta_description' => $this->text($fields['meta_description'] ?? null),
            'canonical_url' => $this->text($fields['canonical_url'] ?? null),
            'published_at' => $this->publishedAt($fields['published_at'] ?? null),
            'tags' => $this->tags($fields['tags'] ?? null),
            'featured_image' => $this->text($fields['featured_image'] ?? null),
            'featured_image_alt' => $this->text($fields['featured_image_alt'] ?? null),
            'body' => $body,
        ];
    }

    /**
     * The Post a document matches: the one holding its Slug now or as an old
     * Slug. Deleted Posts match too, since their Slugs stay taken; only a new
     * Post can be made from a document that matches one.
     */
    public function matchingPost(string $slug): ?Post
    {
        if ($slug === '') {
            return null;
        }

        return Post::withTrashed()->where('slug', $slug)->first()
            ?? PostSlugRedirect::query()->where('old_slug', $slug)->first()?->post()->withTrashed()->first();
    }

    /**
     * The Slug suffixed -2, -3, … until no Post, deleted or not, holds it now
     * or as an old Slug.
     */
    public function freeSlug(string $slug): string
    {
        return Slug::unique($slug, 'post', fn (string $candidate): bool => $candidate === $slug
            || Post::withTrashed()->where('slug', $candidate)->exists()
            || PostSlugRedirect::query()->where('old_slug', $candidate)->exists());
    }

    private function frontMatterParser(): FrontMatterParser
    {
        return new FrontMatterParser(new SymfonyYamlFrontMatterParser);
    }

    /**
     * Undo the damage a Markdown editor (Notion, for one) does to front matter
     * on a round trip: keys turned into headings ("## title: …"), trailing
     * spaces added as line breaks, and the closing "---" dropped. The block is
     * read to the closing "---" when that parses, or else to the first blank
     * line. A document that does not open with "---", or whose block still
     * does not parse, is returned unchanged.
     */
    private function repairFrontMatter(string $markdown): string
    {
        $markdown = (string) preg_replace('/\A\x{FEFF}/u', '', $markdown);
        $lines = preg_split('/\R/', $markdown) ?: [];

        if (trim($lines[0] ?? '') !== '---') {
            return $markdown;
        }

        $closing = null;

        foreach (array_slice($lines, 1, preserve_keys: true) as $index => $line) {
            if (rtrim($line) === '---') {
                $closing = $index;
                break;
            }
        }

        $firstContent = 1;

        while (isset($lines[$firstContent]) && trim($lines[$firstContent]) === '') {
            $firstContent++;
        }

        $firstBlank = $firstContent;

        while (isset($lines[$firstBlank]) && trim($lines[$firstBlank]) !== '' && rtrim($lines[$firstBlank]) !== '---') {
            $firstBlank++;
        }

        $candidates = array_filter([
            $closing === null ? null : [1, $closing, $closing + 1],
            [$firstContent, $firstBlank, $firstBlank],
        ]);

        foreach ($candidates as [$start, $end, $bodyStart]) {
            $block = array_map(
                fn (string $line): string => (string) preg_replace('/^#{1,6}[ \t]+(?=[a-z_]+:)/', '', rtrim($line)),
                array_slice($lines, $start, $end - $start),
            );
            $repaired = "---\n".implode("\n", $block)."\n---\n".implode("\n", array_slice($lines, $bodyStart));

            try {
                if (is_array($this->frontMatterParser()->parse($repaired)->getFrontMatter())) {
                    return $repaired;
                }
            } catch (InvalidFrontMatterException) {
                continue;
            }
        }

        return $markdown;
    }

    private function text(mixed $value): string
    {
        return is_string($value) || is_int($value) || is_float($value) ? trim((string) $value) : '';
    }

    /**
     * The publish date, read in the Blog timezone, as a UTC moment. YAML
     * reads an unquoted date as a UTC timestamp, so its wall-clock time is
     * reinterpreted in the Blog timezone.
     */
    private function publishedAt(mixed $value): ?CarbonImmutable
    {
        if (is_int($value)) {
            $value = Carbon::createFromTimestamp($value, 'UTC')->format('Y-m-d H:i:s');
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, BlogDate::timezone())->utc();
        } catch (InvalidFormatException) {
            return null;
        }
    }

    /**
     * @return list<string>
     */
    private function tags(mixed $value): array
    {
        $names = is_string($value) ? explode(',', $value) : (is_array($value) ? $value : []);

        return array_values(array_filter(
            array_map(fn (mixed $name): string => $this->text($name), $names),
            fn (string $name): bool => $name !== '',
        ));
    }
}
