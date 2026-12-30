<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\BrandDomain;

/**
 * The site the current request belongs to: the central portal or one Brand domain.
 */
final readonly class Site
{
    private function __construct(public ?BrandDomain $domain) {}

    public static function portal(): self
    {
        return new self(null);
    }

    public static function brand(BrandDomain $domain): self
    {
        return new self($domain);
    }

    public static function current(): self
    {
        return app(self::class);
    }

    public function isPortal(): bool
    {
        return $this->domain === null;
    }

    public function brandModel(): ?Brand
    {
        return $this->domain?->brand;
    }

    /**
     * Identifies which site a session was created on.
     */
    public function key(): string
    {
        return $this->domain === null ? 'portal' : 'brand-domain:'.$this->domain->id;
    }
}
