<?php

namespace Alsbury\Blog;

use Alsbury\Blog\Contracts\BlogAuthor;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Entry points the host uses to reach the Blog.
 */
final class Blog
{
    /**
     * The host's user model, named by `blog.user_model`.
     *
     * @return class-string<Model&BlogAuthor>
     *
     * @throws InvalidArgumentException
     */
    public static function userModel(): string
    {
        $model = config('blog.user_model');

        if (! is_string($model) || ! is_subclass_of($model, Model::class) || ! is_subclass_of($model, BlogAuthor::class)) {
            throw new InvalidArgumentException('blog.user_model must name an Eloquent model that implements '.BlogAuthor::class.'.');
        }

        return $model;
    }
}
