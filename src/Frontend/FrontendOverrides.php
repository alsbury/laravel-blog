<?php

namespace Alsbury\Blog\Frontend;

use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;

/**
 * The site's copies of the Blog's frontend files, in
 * resources/js/vendor/blog. Each copy is recorded with the hash of the
 * package file it came from, so a later package release that changes the
 * original can be flagged.
 */
class FrontendOverrides
{
    public const string RECORD = '.blog-overrides.json';

    public function __construct(private readonly Filesystem $files) {}

    /**
     * The package's frontend source, which the site's copies mirror.
     */
    public function packagePath(string $file = ''): string
    {
        return rtrim(dirname(__DIR__, 2).'/resources/js/'.$file, '/');
    }

    public function overridesPath(string $file = ''): string
    {
        return rtrim(resource_path('js/vendor/blog/'.$file), '/');
    }

    /**
     * Copies a package file to the site, unless the site already has one
     * and $force is false. Returns false when it was left alone.
     *
     * @throws InvalidArgumentException
     */
    public function publish(string $file, bool $force = false): bool
    {
        $file = $this->normalize($file);
        $source = $this->packagePath($file);

        if (! $this->files->isFile($source)) {
            throw new InvalidArgumentException("The Blog has no frontend file [{$file}].");
        }

        $target = $this->overridesPath($file);

        if ($this->files->exists($target) && ! $force) {
            return false;
        }

        $this->files->ensureDirectoryExists(dirname($target));
        $this->files->copy($source, $target);

        $record = $this->record();
        $record[$file] = (string) $this->files->hash($source, 'sha256');
        $this->saveRecord($record);

        return true;
    }

    /**
     * Every package file under a folder, such as "pages" or "components".
     *
     * @return list<string>
     */
    public function filesIn(string $folder): array
    {
        $base = $this->packagePath();

        $files = array_map(
            fn ($file): string => ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($base))), '/'),
            $this->files->allFiles($this->packagePath($this->normalize($folder))),
        );

        sort($files);

        return $files;
    }

    /**
     * Each of the site's copies and how it stands against the package:
     * "current" when the package file is as it was when published,
     * "changed" when the package has changed it since, "removed" when the
     * package no longer has it, and "unrecorded" when it wasn't published
     * with blog:publish.
     *
     * @return array<string, 'current'|'changed'|'removed'|'unrecorded'>
     */
    public function statuses(): array
    {
        $root = $this->overridesPath();

        if (! $this->files->isDirectory($root)) {
            return [];
        }

        $record = $this->record();
        $statuses = [];

        foreach ($this->files->allFiles($root, true) as $file) {
            $relative = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($root))), '/');

            if ($relative === self::RECORD) {
                continue;
            }

            $source = $this->packagePath($relative);

            $statuses[$relative] = match (true) {
                ! $this->files->isFile($source) => 'removed',
                ! isset($record[$relative]) => 'unrecorded',
                $record[$relative] === $this->files->hash($source, 'sha256') => 'current',
                default => 'changed',
            };
        }

        ksort($statuses);

        return $statuses;
    }

    /**
     * @throws InvalidArgumentException
     */
    private function normalize(string $file): string
    {
        $file = trim(str_replace('\\', '/', $file), '/');

        if ($file === '' || str_contains($file, '..')) {
            throw new InvalidArgumentException("[{$file}] is not a path inside the Blog's frontend.");
        }

        return $file;
    }

    /**
     * @return array<string, string>
     */
    private function record(): array
    {
        $path = $this->overridesPath(self::RECORD);

        if (! $this->files->isFile($path)) {
            return [];
        }

        $record = json_decode($this->files->get($path), true);

        return is_array($record) ? array_filter($record, 'is_string') : [];
    }

    /**
     * @param  array<string, string>  $record
     */
    private function saveRecord(array $record): void
    {
        ksort($record);

        $this->files->put($this->overridesPath(self::RECORD), json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    }
}
