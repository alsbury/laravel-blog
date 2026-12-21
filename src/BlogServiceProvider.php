<?php

namespace Alsbury\Blog;

use Alsbury\Blog\Authorization\PermissionNameAuthorizer;
use Alsbury\Blog\Console\PrunePostImagesCommand;
use Alsbury\Blog\Contracts\BlogAuthorizer;
use Alsbury\Blog\Contracts\BlogMediaStore;
use Alsbury\Blog\Contracts\BlogVisibility;
use Alsbury\Blog\Media\S3BlogMediaStore;
use Alsbury\Blog\Visibility\ConfigBlogVisibility;
use Illuminate\Support\ServiceProvider;

/**
 * Registers the Blog's default contract implementations and its console
 * commands. A host replaces any default by binding its own in a service
 * provider of its own.
 */
class BlogServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $singletons = [
        BlogAuthorizer::class => PermissionNameAuthorizer::class,
        BlogMediaStore::class => S3BlogMediaStore::class,
        BlogVisibility::class => ConfigBlogVisibility::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/blog.php', 'blog');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/blog.php' => config_path('blog.php'),
        ], 'blog-config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                PrunePostImagesCommand::class,
            ]);
        }
    }
}
