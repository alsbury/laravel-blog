<?php

use Alsbury\Blog\Http\Controllers\Dashboard\PostController;
use Alsbury\Blog\Http\Controllers\Dashboard\PostDocumentController;
use Alsbury\Blog\Http\Controllers\Dashboard\PostImageController;
use Alsbury\Blog\Http\Controllers\Dashboard\PostPreviewController;
use Alsbury\Blog\Http\Controllers\Dashboard\TagController;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\Tag;
use Illuminate\Support\Facades\Route;

Route::middleware('can:viewAny,'.Post::class)->group(function () {
    Route::post('posts/preview', PostPreviewController::class)->name('posts.preview');
    Route::post('images/presign', [PostImageController::class, 'presign'])->middleware('throttle:60,1')->name('images.presign');
    Route::post('images/complete', [PostImageController::class, 'complete'])->middleware('throttle:60,1')->name('images.complete');
    Route::post('posts/import', [PostDocumentController::class, 'store'])->middleware('throttle:30,1')->name('posts.import');
    Route::get('posts/template', [PostDocumentController::class, 'template'])->name('posts.template');
    Route::get('posts/{post}/download', [PostDocumentController::class, 'download'])->name('posts.download');
    Route::resource('posts', PostController::class)->except(['show']);
    Route::patch('posts/{post}/restore', [PostController::class, 'restore'])->withTrashed()->name('posts.restore');
    Route::delete('posts/{post}/force', [PostController::class, 'forceDestroy'])->withTrashed()->name('posts.force-destroy');
    Route::post('posts/{post}/revisions/{revision}/restore', [PostController::class, 'restoreRevision'])->scopeBindings()->name('posts.revisions.restore');
});

Route::middleware('can:viewAny,'.Tag::class)->group(function () {
    Route::resource('tags', TagController::class)->only(['index', 'update', 'destroy']);
    Route::patch('tags/{tag}/restore', [TagController::class, 'restore'])->withTrashed()->name('tags.restore');
    Route::delete('tags/{tag}/force', [TagController::class, 'forceDestroy'])->withTrashed()->name('tags.force-destroy');
});
