<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Routes File
    |--------------------------------------------------------------------------
    |
    | The file that maps AGI script names to handlers with AgiRoute::script().
    | It is loaded for Artisan commands only, and skipped when it is missing.
    |
    */

    'routes' => base_path('routes/agi.php'),

    /*
    |--------------------------------------------------------------------------
    | AGI
    |--------------------------------------------------------------------------
    |
    | "config_file" is an optional phpagi.conf, used for the festival and
    | cepstral sections. When null, php-agi looks for its default file,
    | /etc/asterisk/phpagi.conf. "temp_dir" holds generated speech files, so
    | Asterisk must be able to read it. "debug" logs to the Asterisk console.
    |
    */

    'config_file' => env('AGI_CONFIG_FILE'),

    'temp_dir' => env('AGI_TEMP_DIR', storage_path('app/agi')),

    'debug' => (bool) env('AGI_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | FastAGI Server
    |--------------------------------------------------------------------------
    |
    | Defaults for "php artisan agi:serve". FastAGI has no authentication, so
    | only bind to an address that nothing but Asterisk can reach. Each call
    | runs in its own PHP process, and "max_connections" caps how many.
    |
    */

    'fastagi' => [
        'host' => env('FASTAGI_HOST', '127.0.0.1'),
        'port' => (int) env('FASTAGI_PORT', 4573),
        'max_connections' => (int) env('FASTAGI_MAX_CONNECTIONS', 50),
    ],

    /*
    |--------------------------------------------------------------------------
    | Asterisk Manager Interface (AMI)
    |--------------------------------------------------------------------------
    |
    | The manager.conf user that the Ami facade and "php artisan ami:listen"
    | log in with. "timeout" is in seconds, for connecting and for replies.
    |
    */

    'ami' => [
        'host' => env('AMI_HOST', '127.0.0.1'),
        'port' => (int) env('AMI_PORT', 5038),
        'username' => env('AMI_USER'),
        'secret' => env('AMI_SECRET'),
        'timeout' => (int) env('AMI_TIMEOUT', 10),
    ],

];
