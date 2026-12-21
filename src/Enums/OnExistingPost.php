<?php

namespace Alsbury\Blog\Enums;

/**
 * What an import does when its Slug, or an old Slug, belongs to a Post:
 * update that Post from the document, or create a new Draft with a -2 Slug.
 */
enum OnExistingPost: string
{
    case Update = 'update';
    case New = 'new';
}
