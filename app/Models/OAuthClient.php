<?php

namespace App\Models;

use Laravel\Passport\Client;
use Mindtwo\LaravelIdentity\Concerns\HasOidcMetadata;

class OAuthClient extends Client
{
    use HasOidcMetadata;

    protected $table = 'oauth_clients';
}
