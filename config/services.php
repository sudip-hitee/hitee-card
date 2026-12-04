<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_NOTIFICATIONS_CHANNEL'),
        ],
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI', env('APP_URL').'/auth/facebook/callback'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', env('APP_URL').'/auth/google/callback'),
    ],

    'khalti' => [
        'public_key' => env('KHALTI_PUBLIC_KEY'),
        'secret_key' => env('KHALTI_SECRET_KEY'),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook' => env('STRIPE_WEBHOOK_SECRET'),
        'currency' => env('STRIPE_CURRENCY', 'usd'),
    ],

    /*
    | OSRM-compatible routing backend used for road-network distances.
    | The default points at the public demo server — fine for development,
    | but rate-limited and not for production. Point OSRM_BASE_URL at a
    | self-hosted OSRM instance for real traffic. Set it empty to disable
    | routing and always fall back to straight-line distance.
    */
    'osrm' => [
        'base_url' => env('OSRM_BASE_URL', 'https://router.project-osrm.org'),
        'profile' => env('OSRM_PROFILE', 'driving'),
        'timeout' => env('OSRM_TIMEOUT', 4),
        'cache_ttl' => env('OSRM_CACHE_TTL', 300),
        'path_cache_ttl' => env('OSRM_PATH_CACHE_TTL', 86400),
    ],

    /*
    | OSRM foot-profile instance used for precise walking access/egress
    | guidance (distance and duration follow the real road/footpath network
    | instead of straight-line estimates). Leave empty to fall back to
    | straight-line walking estimates.
    */
    'osrm_foot' => [
        'base_url' => env('OSRM_FOOT_BASE_URL', ''),
        'timeout' => env('OSRM_FOOT_TIMEOUT', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Nominatim Geocoding (place autocomplete)
    |--------------------------------------------------------------------------
    | Self-hosted Nominatim instance used for place suggestions in the route
    | finder. Leave empty to disable place suggestions — stop search keeps
    | working from the local cache regardless.
    |
    */
    'nominatim' => [
        'base_url' => env('NOMINATIM_BASE_URL', ''),
        'timeout' => env('NOMINATIM_TIMEOUT', 3),
        'cache_ttl' => env('NOMINATIM_CACHE_TTL', 600),
    ],

    /*
    | External transit network data imported for the public transit map.
    | Imported rows are upserted by (source, external_id) and never mixed
    | into the authoritative stops/routes used by the route finder.
    */
    'gaadiguide' => [
        'base_url' => env('GAADIGUIDE_API_BASE_URL', 'https://gaadiguide-app-1.onrender.com'),
        'timeout' => env('GAADIGUIDE_TIMEOUT', 20),
    ],

    'fleet' => [
        'base_url' => env('FLEET_API_BASE_URL'),
        'api_token' => env('FLEET_API_TOKEN'),
        'webhook_secret' => env('FLEET_WEBHOOK_SECRET'),
        'connect_timeout_seconds' => (float) env('FLEET_API_CONNECT_TIMEOUT', 2),
        'timeout_seconds' => (float) env('FLEET_API_TIMEOUT', 8),
    ],

];
