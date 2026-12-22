<?php

use Alsbury\Blog\BlogServiceProvider;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    File::deleteDirectory(database_path('migrations'));
    File::ensureDirectoryExists(database_path('migrations'));
});

afterEach(function () {
    File::deleteDirectory(database_path('migrations'));
});

test('a new site gets every Blog migration under its shipped name', function () {
    $this->artisan('vendor:publish', ['--tag' => 'blog-migrations'])->assertSuccessful();

    $published = collect(File::files(database_path('migrations')))->map->getFilename()->sort()->values()->all();
    $shipped = collect(BlogServiceProvider::migrationPublishPaths())->keys()->map(fn (string $path): string => basename($path))->sort()->values()->all();

    expect($published)->toBe($shipped)->toHaveCount(10);
});

test('publishing again skips migrations the site already has', function () {
    $this->artisan('vendor:publish', ['--tag' => 'blog-migrations'])->assertSuccessful();
    $first = array_key_first(BlogServiceProvider::migrationPublishPaths());
    File::put(database_path('migrations/'.basename($first)), '<?php // customised by the site');

    $this->artisan('vendor:publish', ['--tag' => 'blog-migrations'])->assertSuccessful();

    expect(File::files(database_path('migrations')))->toHaveCount(10)
        ->and(File::get(database_path('migrations/'.basename($first))))->toBe('<?php // customised by the site');
});
