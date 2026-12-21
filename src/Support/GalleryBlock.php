<?php

namespace Alsbury\Blog\Support;

use InvalidArgumentException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * A set of uploaded images placed in a Post body with a Gallery Block: a
 * fenced code block whose language is `embed:gallery`, holding YAML settings.
 *
 * ```embed:gallery
 * layout: masonry
 * columns: 3
 * caption: Optional text shown under the gallery.
 * images:
 *   - url: https://media.example.com/blog/<uuid>/1600.jpg
 *     alt: A family on the bridge at golden hour
 *     caption: Optional text shown under this image.
 * ```
 *
 * Only these keys and layouts are accepted, and every image must be an
 * upload to the Blog, so a block can never place anything else on the page.
 */
final readonly class GalleryBlock
{
    public const string LANGUAGE = 'embed:gallery';

    /** @var list<string> */
    public const array KEYS = ['layout', 'columns', 'caption', 'images'];

    /** @var list<string> */
    public const array IMAGE_KEYS = ['url', 'alt', 'caption'];

    /** @var list<string> */
    public const array LAYOUTS = ['side-by-side', 'grid', 'masonry', 'carousel'];

    /** @var list<string> The layouts laid out in columns. */
    public const array COLUMN_LAYOUTS = ['grid', 'masonry'];

    public const int MIN_COLUMNS = 2;

    public const int MAX_COLUMNS = 4;

    public const int MAX_IMAGES = 30;

    /**
     * @param  list<array{url: string, alt: string, caption: ?string}>  $images
     */
    private function __construct(
        public string $layout,
        public int $columns,
        public ?string $caption,
        public array $images,
    ) {}

    /**
     * Read a Gallery Block's YAML settings.
     *
     * @throws InvalidArgumentException when the settings are not a valid gallery.
     */
    public static function fromBlock(string $settings): self
    {
        $values = self::settings($settings);

        $unknown = array_diff(array_map(strval(...), array_keys($values)), self::KEYS);

        if ($unknown !== []) {
            throw new InvalidArgumentException('"'.reset($unknown).'" is not a gallery setting. Use only '.implode(', ', self::KEYS).'.');
        }

        $layout = self::optionalText($values, 'layout') ?? 'grid';

        if (! in_array($layout, self::LAYOUTS, true)) {
            throw new InvalidArgumentException("\"{$layout}\" is not a gallery layout. Use one of ".implode(', ', self::LAYOUTS).'.');
        }

        $images = self::images($values['images'] ?? null);
        $columns = self::columns($values['columns'] ?? null, count($images));

        return new self($layout, $columns, self::optionalText($values, 'caption'), $images);
    }

    /**
     * The images a block names, with their alt text, even when the rest of
     * its settings are invalid, so every image in a body can be checked.
     *
     * @return list<array{url: string, alt: string}>
     */
    public static function imagesIn(string $settings): array
    {
        try {
            $values = self::settings($settings);
        } catch (InvalidArgumentException) {
            return [];
        }

        $images = [];

        foreach (is_array($values['images'] ?? null) ? $values['images'] : [] as $image) {
            if (is_array($image) && is_string($image['url'] ?? null)) {
                $images[] = [
                    'url' => trim($image['url']),
                    'alt' => is_scalar($image['alt'] ?? null) ? trim((string) $image['alt']) : '',
                ];
            }
        }

        return $images;
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function settings(string $settings): array
    {
        try {
            $values = Yaml::parse($settings);
        } catch (ParseException $exception) {
            throw new InvalidArgumentException('its settings are not valid YAML ('.$exception->getMessage().').');
        }

        if (! is_array($values) || array_is_list($values)) {
            throw new InvalidArgumentException('it needs settings written as "key: value" lines, with a list of images.');
        }

        return $values;
    }

    /**
     * @return list<array{url: string, alt: string, caption: ?string}>
     */
    private static function images(mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value) || $value === []) {
            throw new InvalidArgumentException('it needs a list of images, each with a url and alt text.');
        }

        if (count($value) > self::MAX_IMAGES) {
            throw new InvalidArgumentException('it can hold at most '.self::MAX_IMAGES.' images.');
        }

        $images = [];

        foreach ($value as $index => $image) {
            $number = $index + 1;

            if (! is_array($image) || array_is_list($image)) {
                throw new InvalidArgumentException("image {$number} needs \"key: value\" settings, starting with url.");
            }

            $unknown = array_diff(array_map(strval(...), array_keys($image)), self::IMAGE_KEYS);

            if ($unknown !== []) {
                throw new InvalidArgumentException("image {$number}: \"".reset($unknown).'" is not an image setting. Use only '.implode(', ', self::IMAGE_KEYS).'.');
            }

            $url = self::optionalText($image, 'url', "image {$number}'s");

            if ($url === null) {
                throw new InvalidArgumentException("image {$number} needs a url.");
            }

            $images[] = [
                'url' => $url,
                'alt' => self::optionalText($image, 'alt', "image {$number}'s") ?? '',
                'caption' => self::optionalText($image, 'caption', "image {$number}'s"),
            ];
        }

        return $images;
    }

    /**
     * The column count: as given, or three (fewer when there are fewer images).
     */
    private static function columns(mixed $value, int $imageCount): int
    {
        if ($value === null) {
            return max(self::MIN_COLUMNS, min(3, $imageCount));
        }

        if (! is_int($value) || $value < self::MIN_COLUMNS || $value > self::MAX_COLUMNS) {
            throw new InvalidArgumentException('its columns must be a number from '.self::MIN_COLUMNS.' to '.self::MAX_COLUMNS.'.');
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $values
     */
    private static function optionalText(array $values, string $key, string $owner = 'its'): ?string
    {
        $value = $values[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw new InvalidArgumentException("{$owner} {$key} must be plain text.");
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
