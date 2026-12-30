<?php

namespace App\Enums;

enum ContactStage: string
{
    case Lead = 'lead';
    case Customer = 'customer';
    case Archived = 'archived';
}
