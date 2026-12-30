<?php

namespace App\Enums;

/**
 * Several members may hold Owner, which is how shared control is supported.
 */
enum OrganizationRole: string
{
    case Owner = 'owner';
    case Member = 'member';
}
