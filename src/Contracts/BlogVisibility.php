<?php

namespace Alsbury\Blog\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Whether the public Blog is switched on, and who may see it while it is
 * hidden.
 */
interface BlogVisibility
{
    public function isPublic(): bool;

    public function isVisibleTo(?Authenticatable $user): bool;
}
