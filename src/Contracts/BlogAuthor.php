<?php

namespace Alsbury\Blog\Contracts;

use Alsbury\Blog\Models\Author;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The host's user, as the Blog sees it: someone who writes Posts. The host
 * user model implements this, and `blog.user_model` names that class.
 *
 * @phpstan-require-extends Model
 *
 * @property-read Author|null $authorProfile
 */
interface BlogAuthor extends Authenticatable, Authorizable
{
    /**
     * The name shown on this Author's Posts.
     */
    public function bylineName(): string;

    /**
     * The public Author Profile shown on this Author's Posts.
     *
     * @return HasOne<Author, covariant Model>
     */
    public function authorProfile(): HasOne;

    /**
     * The Agent Connection the current request came through, or null when
     * the Author is acting for themselves.
     */
    public function agentConnectionId(): ?string;
}
