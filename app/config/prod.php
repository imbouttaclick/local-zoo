<?php

declare(strict_types=1);

// Для продакшна секреты задаются через переменные окружения либо шифруются отдельным prod APP_KEY
// с помощью `php encrypt.php "..."` (никогда не переиспользуйте локальный APP_KEY в prod).
return [
    'app' => [
        'debug'      => false,
        'api_secret' => getenv('APP_API_SECRET') ?: '',
    ],
    'db' => [
        'password' => getenv('DB_PASSWORD') ?: '',
    ],
];
