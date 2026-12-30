<?php

namespace App\Enums;

enum PostStatus: string
{
    case Queued = 'queued';
    case Publishing = 'publishing';
    case Published = 'published';
    case Failed = 'failed';
}
