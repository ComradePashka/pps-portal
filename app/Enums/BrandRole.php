<?php

namespace App\Enums;

/**
 * Organization owners manage every Brand by default. A separate manager role
 * for non-artists can be added here when it is needed.
 */
enum BrandRole: string
{
    case Contributor = 'contributor';
}
