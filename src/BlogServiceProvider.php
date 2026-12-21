<?php

namespace Alsbury\Blog;

use Alsbury\Blog\Authorization\PermissionNameAuthorizer;
use Alsbury\Blog\Console\ListOverridesCommand;
use Alsbury\Blog\Console\PrunePostImagesCommand;
use Alsbury\Blog\Console\PublishFrontendCommand;
use Alsbury\Blog\Contracts\BlogAuthorizer;
use Alsbury\Blog\Contracts\BlogMediaStore;
use Alsbury\Blog\Contracts\BlogVisibility;
use Alsbury\Blog\Contracts\ToolCallRecorder;
use Alsbury\Blog\Mcp\BlogMcpSection;
use Alsbury\Blog\Mcp\NullToolCallRecorder;
use Alsbury\Blog\Media\S3BlogMediaStore;
use Alsbury\Blog\Visibility\ConfigBlogVisibility;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\FileViewFinder;
use Laravel\Mcp\Server;

/**
 * Registers the Blog's default contract implementations, its MCP section
 * (when laravel/mcp is installed) and its console commands. A host replaces any default by binding its own in a service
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
        ToolCallRecorder::class => NullToolCallRecorder::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/blog.php', 'blog');

        if (class_exists(Server::class)) {
            $this->app->tag([BlogMcpSection::class], 'mcp.sections');
        }
    }

    /**
     * Where `blog::` pages are found: a page the site published to
     * resources/js/vendor/blog/pages first, then the package's own.
     *
     * @return list<string>
     */
    public static function pagePaths(): array
    {
        return [
            resource_path('js/vendor/blog/pages'),
            dirname(__DIR__).'/resources/js/pages',
        ];
    }

    /**
     * Map each package migration to the same file name in the host's migrations folder.
     *
     * Names are kept as shipped, not re-timestamped, so a site that already has a Blog
     * migration skips it on publish instead of getting a duplicate.
     *
     * @return array<string, string>
     */
    public static function migrationPublishPaths(): array
    {
        $paths = [];

        foreach (glob(dirname(__DIR__).'/database/migrations/*.php') ?: [] as $migration) {
            $paths[$migration] = database_path('migrations/'.basename($migration));
        }

        return $paths;
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/blog.php' => config_path('blog.php'),
        ], 'blog-config');

        $this->publishes(self::migrationPublishPaths(), 'blog-migrations');

        $this->callAfterResolving('inertia.view-finder', function (FileViewFinder $finder): void {
            $finder->addNamespace('blog', self::pagePaths());
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                ListOverridesCommand::class,
                PrunePostImagesCommand::class,
                PublishFrontendCommand::class,
            ]);
        }
    }
}
