<?php

namespace Alsbury\Blog\Support;

use InvalidArgumentException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * An uploaded image placed in a Post body with an Image Block: a fenced
 * code block whose language is `embed:image`, holding YAML settings.
 *
 * ```embed:image
 * url: https://media.example.com/blog/<uuid>/1600.jpg
 * alt: A family on the bridge at golden hour
 * caption: Optional text shown under the image.
 * ```
 *
 * Only these keys are accepted, and the url must be an upload to the Blog.
 */
final readonly class ImageBlock
{
    public const string LANGUAGE = 'embed:image';

    public const string TYPE = 'image';

    /** @var list<string> */
    public const array KEYS = ['url', 'alt', 'caption'];

    private function __construct(
        public string $url,
        public string $alt,
        public ?string $caption,
    ) {}

    /**
     * Read an Image Block's YAML settings.
     *
     * @throws InvalidArgumentException when the settings are not a valid image.
     */
    public static function fromBlock(string $settings): self
    {
        try {
            $values = Yaml::parse($settings);
        } catch (ParseException $exception) {
            throw new InvalidArgumentException('its settings are not valid YAML ('.$exception->getMessage().').');
        }

        if (! is_array($values) || array_is_list($values)) {
            throw new InvalidArgumentException('it needs settings written as "key: value" lines, starting with url.');
        }

        $unknown = array_diff(array_map(strval(...), array_keys($values)), self::KEYS);

        if ($unknown !== []) {
            throw new InvalidArgumentException('"'.reset($unknown).'" is not an image setting. Use only '.implode(', ', self::KEYS).'.');
        }

        $url = self::optionalText($values, 'url');

        if ($url === null) {
            throw new InvalidArgumentException('it needs a url.');
        }

        return new self($url, self::optionalText($values, 'alt') ?? '', self::optionalText($values, 'caption'));
    }

    /**
     * The image a block names, with its alt text, even when the rest of
     * its settings are invalid, so every image in a body can be checked.
     *
     * @return array{url: string, alt: string}|null
     */
    public static function imageIn(string $settings): ?array
    {
        try {
            $values = Yaml::parse($settings);
        } catch (ParseException) {
            return null;
        }

        if (! is_array($values) || ! is_string($values['url'] ?? null)) {
            return null;
        }

        return [
            'url' => trim($values['url']),
            'alt' => is_scalar($values['alt'] ?? null) ? trim((string) $values['alt']) : '',
        ];
    }

    /**
     * @param  array<array-key, mixed>  $values
     */
    private static function optionalText(array $values, string $key): ?string
    {
        $value = $values[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw new InvalidArgumentException("its {$key} must be plain text.");
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
