<?php

/*
| Games and apps that run in a browser call these addresses from their own site.
| They use no cookies, so any site may call them: a sign-in still needs the code
| and PKCE verifier, and the rest needs an access token.
*/

return [

    'paths' => ['.well-known/*', 'oauth/token', 'oauth/userinfo'],

    'allowed_methods' => ['GET', 'POST'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];
