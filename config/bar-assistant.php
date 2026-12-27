<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Version
    |--------------------------------------------------------------------------
    |
    | Bar Assistant version.
    |
    */

    'version' => env('BAR_ASSISTANT_VERSION', 'develop'),
    'check_for_updates' => (bool) env('CHECK_FOR_UPDATES', true),

    /*
    |--------------------------------------------------------------------------
    | Allow registration
    |--------------------------------------------------------------------------
    |
    | This option determines if you allow registration endpoint. You can
    | still add new user via artisan commands.
    |
    */

    'allow_registration' => env(
        'ALLOW_REGISTRATION',
        true
    ),

    /*
    |--------------------------------------------------------------------------
    | Max bars per user
    |--------------------------------------------------------------------------
    |
    | This will limit how many bars can a single user create
    |
    */

    'max_default_bars' => 1,
    'max_premium_bars' => 10,

    /*
    |--------------------------------------------------------------------------
    | Mail confirmation
    |--------------------------------------------------------------------------
    |
    | Require user to confirm email before accesing the application
    |
    */

    'mail_require_confirmation' => env('MAIL_REQUIRE_CONFIRMATION', false),

    'mail_reset_url' => env('MAIL_RESET_URL', null),
    'mail_confirm_url' => env('MAIL_CONFIRM_URL', null),

    /*
    |--------------------------------------------------------------------------
    | Billing information
    |--------------------------------------------------------------------------
    |
    | Cashier configuration
    |
    */

    'enable_billing' => env('ENABLE_BILLING', false),
    'prices' => explode('|', (string) env('BILLING_PRODUCT_PRICES', '')),

    'metrics' => [
        'enabled' => (bool) env('METRICS_ENABLED', false),
        'allowed_ips' => explode(',', (string) env('METRICS_ALLOWED_IPS', '')),
    ],

    'enable_feeds' => (bool) env('ENABLE_FEEDS', false),

    'enable_password_login' => (bool) env('ENABLE_PASSWORD_LOGIN', true),

    /*
    |--------------------------------------------------------------------------
    | Login token expiration
    |--------------------------------------------------------------------------
    |
    | Number of days a login token remains valid. Set to 0 or a negative
    | value to issue login tokens that never expire. Unparseable values
    | fall back to the 14 day default.
    |
    */

    'auth' => [
        'token_expiration_days' => filter_var(
            env('AUTH_TOKEN_EXPIRATION_DAYS', 14),
            FILTER_VALIDATE_INT,
            ['options' => ['default' => 14]]
        ),
    ],

    'scraping_client' => [
        'proxy' => env('SCRAPING_HTTP_PROXY', null),
        'cert' => env('SCRAPING_CLIENT_CERT', null),
    ],

    'image_fetch' => [
        'allowed_hosts' => array_map(
            trim(...),
            array_filter(explode(',', (string) env('IMAGE_FETCH_ALLOWED_HOSTS', '')))
        ),
    ],

    'ai' => [
        'provider' => env('GEN_AI_PROVIDER', null),
        'model' => env('GEN_AI_MODEL', null),
        'provider_image' => env('GEN_AI_IMAGE_PROVIDER', null),
        'model_image' => env('GEN_AI_IMAGE_MODEL', null),
        'provider_classification' => env('GEN_AI_CLASSIFICATION_PROVIDER', null),
        'model_classification' => env('GEN_AI_CLASSIFICATION_MODEL', null),
        'timeout' => env('GEN_AI_TIMEOUT', 180),
    ],
];
