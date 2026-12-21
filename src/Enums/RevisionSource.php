<?php

namespace Alsbury\Blog\Enums;

/**
 * How a Revision's save came about.
 */
enum RevisionSource: string
{
    case Edited = 'edited';
    case Imported = 'imported';
    case Restored = 'restored';
}
