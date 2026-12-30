<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Central portal host
    |--------------------------------------------------------------------------
    |
    | Requests to this host get the portal and the OIDC issuer. All other hosts
    | must be registered Brand domains. The issuer depends on it, so treat a
    | change in production as a migration.
    |
    */

    'host' => strtolower((string) parse_url((string) env('APP_URL', 'http://portal.localhost'), PHP_URL_HOST)),

    /*
    |--------------------------------------------------------------------------
    | Social sign-in
    |--------------------------------------------------------------------------
    |
    | A provider is offered only when its client ID is set in services.php.
    |
    */

    'social_providers' => [
        'facebook' => 'Facebook',
        'apple' => 'Apple',
        'microsoft' => 'Microsoft',
        'github' => 'GitHub',
    ],

    /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    |
    | Originals stay private and untouched. Public pages use resized copies
    | without metadata. Either disk can become object storage later.
    |
    */

    'media' => [
        'original_disk' => env('MEDIA_ORIGINAL_DISK', 'local'),
        'public_disk' => env('MEDIA_PUBLIC_DISK', 'public'),
        'widths' => ['small' => 320, 'thumbnail' => 640, 'full' => 1920],
    ],

    /*
    |--------------------------------------------------------------------------
    | Shop
    |--------------------------------------------------------------------------
    |
    | An order holds its goods. If it is not paid in this time, it is cancelled
    | and the goods return to stock.
    |
    */

    'shop' => [
        'unpaid_order_hours' => (int) env('SHOP_UNPAID_ORDER_HOURS', 72),
    ],

    /*
    |--------------------------------------------------------------------------
    | Social publishing
    |--------------------------------------------------------------------------
    |
    | Meta retires each Graph API version after about two years.
    |
    */

    'meta_graph_version' => env('META_GRAPH_VERSION', 'v25.0'),

    /*
    |--------------------------------------------------------------------------
    | Collaboration agreement
    |--------------------------------------------------------------------------
    |
    | Artists accept this when they join a Brand; the version and date are
    | recorded. Change the version whenever the text changes.
    |
    */

    'collaboration_agreement' => [
        'version' => '2026-12-29',
        'text' => [
            'You keep authorship of your work, and you are credited wherever a Brand shows it.',
            'Work you publish for a Brand can be shown and shared by that Brand.',
            'If you leave, published work stays online unless you remove it. You can remove it from the Brand at any time, including after you leave.',
            'Publish only work you made or may share, and only with the consent of the people shown in it.',
        ],
    ],

];
