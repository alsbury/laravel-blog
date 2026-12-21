<?php

namespace Alsbury\Blog\Authorization;

use Alsbury\Blog\Contracts\BlogAuthorizer;
use Alsbury\Blog\Enums\BlogAbility;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Grants an Ability when the user can() the permission name that
 * `blog.permissions` maps it to. Works with Spatie permissions, or with any
 * Gate the host defines under those names. An unmapped Ability is denied.
 */
class PermissionNameAuthorizer implements BlogAuthorizer
{
    public function allows(Authenticatable $user, BlogAbility $ability): bool
    {
        $permission = config('blog.permissions.'.$ability->value);

        return is_string($permission)
            && $user instanceof Authorizable
            && $user->can($permission);
    }
}
