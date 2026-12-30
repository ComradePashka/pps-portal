<?php

namespace App\Services\Distribution;

class SocialNetworks
{
    /** @var array<string, class-string<SocialNetwork>> */
    public const ALL = [
        'facebook_page' => FacebookPage::class,
        'instagram' => Instagram::class,
        'telegram' => Telegram::class,
    ];

    public function get(string $network): SocialNetwork
    {
        return app(self::ALL[$network]);
    }

    /** @return list<array{key: string, label: string, fields: array<string, string>}> */
    public function options(): array
    {
        return array_map(fn (string $key): array => [
            'key' => $key,
            'label' => $this->get($key)->label(),
            'fields' => $this->get($key)->credentialFields(),
        ], array_keys(self::ALL));
    }
}
