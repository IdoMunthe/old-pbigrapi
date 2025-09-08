<?php

return [
    'oracle' => [
        'driver'   => 'oracle',
        'tns'      => '(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=myserver ip)(PORT=1521)) (CONNECT_DATA=(SERVICE_NAME=orcl)))',
        'host'     => env('DB_HOST', ''),
        'port'     => env('DB_PORT', '1521'),
        'database' => env('DB_DATABASE', ''),
        'username' => env('DB_USERNAME', ''),
        'password' => env('DB_PASSWORD', ''),
        'charset'  => env('DB_CHARSET', 'AL32UTF8'),
        'prefix'   => env('DB_PREFIX', ''),
    ],
];
