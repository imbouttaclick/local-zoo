<?php

declare(strict_types=1);

return [
    'app' => [
        'debug' => true,
        // Зашифрованное значение (сгенерировано через php encrypt.php), безопасно хранить в Git:
        'api_secret' => 'enc:AEc+Xb7JoIrFoE4VWVdgl3on1S668a77vB0PeCnsbFo=',
    ],
    'db' => [
        // Зашифрованный пароль БД (расшифровывается автоматически в App\Config через APP_KEY):
        'password' => 'enc:d0yTNoSAqw5Ii4Wh0BKVjsTjemiFsre934NqHHGlYvHZ8KsF8d+zKDHRxTlcT37Y',
    ],
];
