<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use App\Crypto;

$arg = $argv[1] ?? '';
if ($arg === '--generate-key') {
    echo Crypto::generateKey() . PHP_EOL;
    exit(0);
}

if ($arg === '') {
    echo "Использование:" . PHP_EOL;
    echo "  php encrypt.php \"значение_для_шифрования\"" . PHP_EOL;
    echo "  php encrypt.php --generate-key" . PHP_EOL;
    exit(1);
}

$crypto = new Crypto();
echo $crypto->encrypt($arg) . PHP_EOL;
