<?php

namespace Alsbury\Blog\Enums;

enum PostImagePurpose: string
{
    case Inline = 'inline';
    case Featured = 'featured';
    case Social = 'social';
}
