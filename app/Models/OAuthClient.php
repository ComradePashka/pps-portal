<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Passport\Client;
use Mindtwo\LaravelIdentity\Concerns\HasOidcMetadata;

class OAuthClient extends Client
{
    use HasOidcMetadata;

    protected $table = 'oauth_clients';

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}
