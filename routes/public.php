<?php

use Alsbury\Blog\Http\Controllers\Site\BlogController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BlogController::class, 'index'])->name('blog.index');
Route::get('tag/{tag:slug}', [BlogController::class, 'tag'])->name('blog.tag');
Route::get('{slug}', [BlogController::class, 'show'])->name('blog.show');
