<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An independent hostname of a Brand. Each one is its own OIDC client.
 */
#[Fillable(['host', 'is_primary', 'oidc_client_id', 'oidc_client_secret'])]
#[Hidden(['oidc_client_secret'])]
class BrandDomain extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'oidc_client_secret' => 'encrypted',
        ];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Build an absolute URL on this domain, with the portal's scheme and port.
     */
    public function url(string $path = '/'): string
    {
        $portal = parse_url((string) config('app.url'));
        $port = isset($portal['port']) ? ':'.$portal['port'] : '';

        return ($portal['scheme'] ?? 'https').'://'.$this->host.$port.'/'.ltrim($path, '/');
    }

    public function callbackUrl(): string
    {
        return $this->url('/auth/callback');
    }
}
