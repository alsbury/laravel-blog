<?php

namespace Alsbury\Blog\Tests;

use Alsbury\Blog\Blog;
use Alsbury\Blog\BlogServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\ServiceProvider as InertiaServiceProvider;
use Laravel\Mcp\Server\McpServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Workbench\App\Models\User;

/**
 * Boots the Blog in a bare Laravel app: a workbench User that implements
 * BlogAuthor, the package's own migrations, and the routes a host would mount.
 */
abstract class TestCase extends Orchestra
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        $providers = [InertiaServiceProvider::class, BlogServiceProvider::class];

        if (class_exists(McpServiceProvider::class)) {
            $providers[] = McpServiceProvider::class;
        }

        return $providers;
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('blog.user_model', User::class);
        $app['config']->set('blog.public', true);
        $app['config']->set('blog.routes.dashboard_name_prefix', 'admin.');
        $app['config']->set('filesystems.disks.blog', ['driver' => 'local', 'root' => storage_path('framework/testing/blog')]);
        $app['config']->set('inertia.testing.ensure_pages_exist', false);
        $app['config']->set('view.paths', [__DIR__.'/../workbench/resources/views']);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../workbench/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->group(function (): void {
            Route::get('login', fn (): string => 'Log in')->name('login');

            Blog::publicRoutes();

            Route::middleware('auth')->prefix('dashboard')->name('admin.')->group(function (): void {
                Blog::dashboardRoutes();
            });
        });
    }

    protected function setUp(): void
    {
        parent::setUp();

        Gate::before(function (mixed $user, string $ability): ?bool {
            return $user instanceof User && in_array($ability, $user->permissions, true) ? true : null;
        });
    }
}
