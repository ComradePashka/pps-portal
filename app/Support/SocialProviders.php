<?php

namespace App\Support;

class SocialProviders
{
    /**
     * Providers with credentials configured, as name => label.
     *
     * @return array<string, string>
     */
    public static function enabled(): array
    {
        return array_filter(
            config('portal.social_providers'),
            fn (string $provider): bool => filled(config("services.{$provider}.client_id")),
            ARRAY_FILTER_USE_KEY,
        );
    }
}
