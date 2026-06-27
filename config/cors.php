<?php

/*
| CORS — let the Next.js frontend (its own origin) call this API from the
| browser. FRONTEND_URL is read from .env, e.g. http://localhost:3000 in dev and
| https://app.sembly.com in production.
|
| supports_credentials is true so the upgrade path to httpOnly-cookie auth works
| without another config change.
*/

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [env('FRONTEND_URL', 'http://localhost:3000')],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];
