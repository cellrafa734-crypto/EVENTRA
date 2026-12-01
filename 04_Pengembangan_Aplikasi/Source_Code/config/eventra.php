<?php

return [
    'trusted_proxies' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('TRUSTED_PROXIES', '')),
    ))),

    'super_admin' => [
        'email' => env('SUPERADMIN_EMAIL'),
        'name' => env('SUPERADMIN_NAME'),
        'password' => env('SUPERADMIN_PASSWORD'),
    ],
];