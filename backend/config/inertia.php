<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Server Side Rendering
    |--------------------------------------------------------------------------
    |
    | This application does not use Inertia SSR. The admin panel is rendered
    | client-side from the Vite build served at /build.
    |
    */

    'ssr' => [

        'enabled' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | Page components live in resources/js/Pages (capital P). Keeping this
    | explicit makes the assertInertia() page-exists check work on Linux.
    |
    */

    'pages' => [

        'ensure_pages_exist' => true,

        'paths' => [

            resource_path('js/Pages'),

        ],

        'extensions' => [

            'vue',

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Testing
    |--------------------------------------------------------------------------
    */

    'testing' => [

        'ensure_pages_exist' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | Shared prop keys
    |--------------------------------------------------------------------------
    |
    | The shared prop allowlist is defined in HandleInertiaRequests. Do not
    | expose additional metadata keys to the browser.
    |
    */

    'expose_shared_prop_keys' => false,

    /*
    |--------------------------------------------------------------------------
    | Previous URL
    |--------------------------------------------------------------------------
    */

    'store_previous_url' => false,

    /*
    |--------------------------------------------------------------------------
    | History
    |--------------------------------------------------------------------------
    |
    | Encrypt page props kept in browser history so privileged admin data is
    | not readable after logout.
    |
    */

    'history' => [

        'encrypt' => (bool) env('INERTIA_ENCRYPT_HISTORY', true),

    ],

];
