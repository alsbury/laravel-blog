<?php

namespace Alsbury\Blog\Console;

use Alsbury\Blog\Frontend\FrontendOverrides;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

#[Signature('blog:publish {files?* : Paths inside the package frontend, such as components/PostBody.tsx} {--pages : Publish every page} {--components : Publish every component} {--force : Overwrite copies the site already has}')]
#[Description("Copy Blog pages or components into resources/js/vendor/blog, where they replace the package's")]
class PublishFrontendCommand extends Command
{
    public function handle(FrontendOverrides $overrides): int
    {
        /** @var list<string> $files */
        $files = $this->argument('files');

        if ($this->option('pages')) {
            $files = [...$files, ...$overrides->filesIn('pages')];
        }

        if ($this->option('components')) {
            $files = [...$files, ...$overrides->filesIn('components')];
        }

        if ($files === []) {
            $this->components->error('Name the files to publish, or pass --pages or --components.');

            return self::FAILURE;
        }

        foreach (array_unique($files) as $file) {
            try {
                $published = $overrides->publish($file, (bool) $this->option('force'));
            } catch (InvalidArgumentException $exception) {
                $this->components->error($exception->getMessage());

                return self::FAILURE;
            }

            $published
                ? $this->components->info("Published [{$file}].")
                : $this->components->warn("Skipped [{$file}]: the site already has a copy. Pass --force to overwrite it.");
        }

        return self::SUCCESS;
    }
}
