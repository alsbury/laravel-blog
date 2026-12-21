<?php

namespace Alsbury\Blog\Support;

use InvalidArgumentException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * A YouTube or Vimeo video placed in a Post body with a Video Block: a fenced
 * code block whose language is `embed:video`, holding YAML settings.
 *
 * ```embed:video
 * url: https://www.youtube.com/watch?v=dQw4w9WgXcQ
 * title: A walkthrough of the new dispatch board
 * caption: Optional text shown under the player.
 * start: 1:30
 * ```
 *
 * Only these keys and hosts are accepted, so a block can never place
 * anything on the page but a player from a known host.
 */
final readonly class VideoEmbed
{
    public const string LANGUAGE = 'embed:video';

    /** @var list<string> */
    public const array KEYS = ['url', 'title', 'caption', 'start'];

    private const string YOUTUBE_ID = '/^[A-Za-z0-9_-]{11}$/';

    /** @var list<string> */
    private const array YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com'];

    /** @var list<string> */
    private const array VIMEO_HOSTS = ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'];

    private function __construct(
        public string $provider,
        public string $videoId,
        public string $title,
        public ?string $caption,
        public ?int $startSeconds,
        public ?string $privacyHash,
    ) {}

    /**
     * Read a Video Block's YAML settings.
     *
     * @throws InvalidArgumentException when the settings are not a valid video.
     */
    public static function fromBlock(string $settings): self
    {
        try {
            $values = Yaml::parse($settings);
        } catch (ParseException $exception) {
            throw new InvalidArgumentException('its settings are not valid YAML ('.$exception->getMessage().').');
        }

        if (! is_array($values) || array_is_list($values)) {
            throw new InvalidArgumentException('it needs settings written as "key: value" lines, starting with url and title.');
        }

        $unknown = array_diff(array_map(strval(...), array_keys($values)), self::KEYS);

        if ($unknown !== []) {
            throw new InvalidArgumentException('"'.reset($unknown).'" is not a video setting. Use only '.implode(', ', self::KEYS).'.');
        }

        $url = self::requiredText($values, 'url');
        $title = self::requiredText($values, 'title');
        $caption = self::optionalText($values, 'caption');
        $startSeconds = array_key_exists('start', $values) && $values['start'] !== null
            ? self::seconds($values['start'])
            : null;

        return self::fromUrl($url, $title, $caption, $startSeconds);
    }

    /**
     * The player URL to embed: YouTube's privacy-enhanced domain, or Vimeo
     * with tracking turned off.
     */
    public function embedUrl(): string
    {
        if ($this->provider === 'youtube') {
            $query = $this->startSeconds === null ? '' : '?start='.$this->startSeconds;

            return "https://www.youtube-nocookie.com/embed/{$this->videoId}{$query}";
        }

        $query = http_build_query(array_filter(['h' => $this->privacyHash, 'dnt' => '1']));
        $fragment = $this->startSeconds === null ? '' : "#t={$this->startSeconds}s";

        return "https://player.vimeo.com/video/{$this->videoId}?{$query}{$fragment}";
    }

    private static function fromUrl(string $url, string $title, ?string $caption, ?int $startSeconds): self
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $segments = array_values(array_filter(explode('/', (string) ($parts['path'] ?? ''))));
        parse_str((string) ($parts['query'] ?? ''), $query);

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException("the url must be a YouTube or Vimeo link: {$url}");
        }

        if ($host === 'youtu.be' || in_array($host, self::YOUTUBE_HOSTS, true)) {
            $videoId = match (true) {
                $host === 'youtu.be' => $segments[0] ?? null,
                ($segments[0] ?? null) === 'watch' => is_string($query['v'] ?? null) ? $query['v'] : null,
                in_array($segments[0] ?? null, ['embed', 'shorts', 'live'], true) => $segments[1] ?? null,
                default => null,
            };

            if (! is_string($videoId) || preg_match(self::YOUTUBE_ID, $videoId) !== 1) {
                throw new InvalidArgumentException("the url is not a link to a YouTube video: {$url}");
            }

            $startSeconds ??= is_string($query['t'] ?? null) ? self::secondsFromLinkTime($query['t']) : null;

            return new self('youtube', $videoId, $title, $caption, $startSeconds, null);
        }

        if (in_array($host, self::VIMEO_HOSTS, true)) {
            if ($host === 'player.vimeo.com' && ($segments[0] ?? null) === 'video') {
                array_shift($segments);
            }

            $videoId = $segments[0] ?? '';
            $privacyHash = $segments[1] ?? (is_string($query['h'] ?? null) ? $query['h'] : null);

            if (preg_match('/^\d+$/', $videoId) !== 1 || ($privacyHash !== null && preg_match('/^[A-Za-z0-9]+$/', $privacyHash) !== 1)) {
                throw new InvalidArgumentException("the url is not a link to a Vimeo video: {$url}");
            }

            return new self('vimeo', $videoId, $title, $caption, $startSeconds, $privacyHash);
        }

        throw new InvalidArgumentException("the url must be a YouTube or Vimeo link: {$url}");
    }

    /**
     * @param  array<array-key, mixed>  $values
     */
    private static function requiredText(array $values, string $key): string
    {
        $text = self::optionalText($values, $key);

        if ($text === null) {
            throw new InvalidArgumentException("it needs a {$key}.");
        }

        return $text;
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

    /**
     * A start time given as seconds (90) or as minutes and seconds (1:30, 1:02:03).
     */
    private static function seconds(mixed $value): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }

        if (is_string($value) && preg_match('/^(?:(\d+):)?(\d{1,2}):(\d{2})$|^(\d+)$/', trim($value), $match) === 1) {
            if (($match[4] ?? '') !== '') {
                return (int) $match[4];
            }

            return ((int) $match[1]) * 3600 + ((int) $match[2]) * 60 + (int) $match[3];
        }

        throw new InvalidArgumentException('its start must be seconds (90) or minutes and seconds (1:30).');
    }

    /**
     * A start time from a YouTube share link's t parameter: 90, 90s or 1m30s.
     */
    private static function secondsFromLinkTime(string $time): ?int
    {
        if (preg_match('/^(?:(\d+)h)?(?:(\d+)m)?(?:(\d+)s?)?$/', $time, $match) !== 1 || $time === '') {
            return null;
        }

        return ((int) ($match[1] ?? 0)) * 3600 + ((int) ($match[2] ?? 0)) * 60 + (int) ($match[3] ?? 0);
    }
}
