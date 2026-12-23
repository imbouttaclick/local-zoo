<?php

declare(strict_types=1);

return [
    'app' => [
        'name'  => 'Trello Clone App',
        'debug' => false,
    ],
    'db' => [
        'host'     => getenv('DB_HOST') ?: 'postgres',
        'port'     => getenv('DB_PORT') ?: '5432',
        'database' => getenv('DB_NAME') ?: 'app',
        'username' => getenv('DB_USER') ?: 'app',
        'password' => getenv('DB_PASSWORD') ?: '',
    ],
    'session' => [
        'lifetime'     => (int) (getenv('SESSION_LIFETIME') ?: 3600),
        'lock_timeout' => (int) (getenv('SESSION_LOCK_TIMEOUT') ?: 5),
    ],
];
