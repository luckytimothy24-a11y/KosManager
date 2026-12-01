<?php

return [
    /*
     * Daftar channel notifikasi yang aktif.
     * Channel in-app (DB) selalu aktif dan tidak dikonfigurasi di sini.
     */
    'channels' => array_values(array_filter(explode(',', env('NOTIFICATION_CHANNELS', 'mail,push')))),

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_ENABLED', false),
        'provider' => env('WHATSAPP_PROVIDER', 'null'),
        'api_url' => env('WHATSAPP_API_URL'),
        'api_token' => env('WHATSAPP_API_TOKEN'),
        'sender' => env('WHATSAPP_SENDER'),
    ],
];
