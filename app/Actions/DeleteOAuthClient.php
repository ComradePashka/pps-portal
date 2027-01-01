<?php

namespace App\Actions;

use App\Models\OAuthClient;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

/**
 * Removes a client and everything issued to it. Passport's tables have no foreign keys.
 */
class DeleteOAuthClient
{
    public function handle(?string $clientId): void
    {
        if ($clientId === null) {
            return;
        }

        DB::transaction(function () use ($clientId): void {
            Passport::refreshToken()->newQuery()->whereIn('access_token_id', Passport::token()->newQuery()->where('client_id', $clientId)->select('id'))->delete();
            Passport::token()->newQuery()->where('client_id', $clientId)->delete();
            Passport::authCode()->newQuery()->where('client_id', $clientId)->delete();
            OAuthClient::query()->whereKey($clientId)->delete();
        });
    }
}
