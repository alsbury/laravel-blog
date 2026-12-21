<?php

use Alsbury\Blog\Http\Controllers\Settings\AuthorProfileController;
use Illuminate\Support\Facades\Route;

Route::post('settings/profile/author', [AuthorProfileController::class, 'update'])->name('author-profile.update');
Route::delete('settings/profile/author/photo', [AuthorProfileController::class, 'destroyPhoto'])->name('author-profile.photo.destroy');
