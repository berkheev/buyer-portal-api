<?php

return [

    /*
    | Фронтенд живёт на другом домене и ходит в API из браузера.
    | Разрешаем только перечисленные в CORS_ALLOWED_ORIGINS адреса и только чтение.
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'http://localhost:3000')),
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Content-Type'],

    // Чтобы фронтенд мог прочитать имя файла счёта, если скачивает его через fetch.
    'exposed_headers' => ['Content-Disposition'],

    'max_age' => 3600,

    'supports_credentials' => false,

];
