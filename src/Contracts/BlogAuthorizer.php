<?php

namespace Alsbury\Blog\Contracts;

use Alsbury\Blog\Enums\BlogAbility;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Answers whether a user holds a Blog Ability. The Blog's Policies ask only
 * this, so the host decides how Abilities map onto its own roles.
 */
interface BlogAuthorizer
{
    public function allows(Authenticatable $user, BlogAbility $ability): bool;
}
