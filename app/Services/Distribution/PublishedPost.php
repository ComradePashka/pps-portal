<?php

namespace App\Services\Distribution;

final readonly class PublishedPost
{
    public function __construct(public string $id, public ?string $url = null) {}
}
