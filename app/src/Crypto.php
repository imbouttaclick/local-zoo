<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class Crypto
{
    private const GCM_CIPHER = 'aes-256-gcm';
    private const LEGACY_CBC_CIPHER = 'aes-256-cbc';
    private const GCM_TAG_LENGTH = 16;
    private const MIN_KEY_LENGTH = 16;

    public const PREFIX = 'enc:';
    public const GCM_PREFIX = 'enc:gcm:';

    private string $binaryKey;

    public function __construct(?string $secretKey = null)
    {
        $rawKey = $secretKey ?? (string) getenv('APP_KEY');
        if ($rawKey === '') {
            throw new RuntimeException('Переменная окружения APP_KEY не задана.');
        }

        if (strlen($rawKey) < self::MIN_KEY_LENGTH) {
            throw new RuntimeException(
                sprintf('Ключ APP_KEY слишком короткий (минимум %d символов).', self::MIN_KEY_LENGTH)
            );
        }

        $this->binaryKey = hash('sha256', $rawKey, true);
    }

    public static function generateKey(int $bytes = 32): string
    {
        if ($bytes < 16) {
            throw new RuntimeException('Длина генерируемого ключа должна быть не менее 16 байт.');
        }

        return bin2hex(random_bytes($bytes));
    }

    public function encrypt(string $plainText): string
    {
        $ivLength = (int) openssl_cipher_iv_length(self::GCM_CIPHER);
        $iv = random_bytes($ivLength);
        $tag = '';

        $cipherText = openssl_encrypt(
            $plainText,
            self::GCM_CIPHER,
            $this->binaryKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            self::GCM_TAG_LENGTH
        );

        if ($cipherText === false || strlen($tag) !== self::GCM_TAG_LENGTH) {
            throw new RuntimeException('Ошибка при шифровании данных через OpenSSL (AES-256-GCM).');
        }

        return self::GCM_PREFIX . base64_encode($iv . $tag . $cipherText);
    }

    public function decrypt(string $payload): string
    {
        if (!self::isEncrypted($payload)) {
            return $payload;
        }

        if (str_starts_with($payload, self::GCM_PREFIX)) {
            return $this->decryptGcm(substr($payload, strlen(self::GCM_PREFIX)));
        }

        return $this->decryptLegacyCbc(substr($payload, strlen(self::PREFIX)));
    }

    public static function isEncrypted(mixed $value): bool
    {
        return is_string($value)
            && (str_starts_with($value, self::GCM_PREFIX) || str_starts_with($value, self::PREFIX));
    }

    private function decryptGcm(string $encoded): string
    {
        $decoded = base64_decode($encoded, true);
        if ($decoded === false) {
            throw new RuntimeException('Некорректный формат зашифрованной строки (base64).');
        }

        $ivLength = (int) openssl_cipher_iv_length(self::GCM_CIPHER);
        $headerLength = $ivLength + self::GCM_TAG_LENGTH;
        if (strlen($decoded) < $headerLength) {
            throw new RuntimeException('Слишком короткие зашифрованные данные (GCM).');
        }

        $iv = substr($decoded, 0, $ivLength);
        $tag = substr($decoded, $ivLength, self::GCM_TAG_LENGTH);
        $cipherText = substr($decoded, $headerLength);

        $plainText = openssl_decrypt(
            $cipherText,
            self::GCM_CIPHER,
            $this->binaryKey,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plainText === false) {
            throw new RuntimeException('Ошибка дешифрования (GCM): неверный APP_KEY или повреждённые данные.');
        }

        return $plainText;
    }

    private function decryptLegacyCbc(string $encoded): string
    {
        $decoded = base64_decode($encoded, true);
        if ($decoded === false) {
            throw new RuntimeException('Некорректный формат зашифрованной строки (base64).');
        }

        $ivLength = (int) openssl_cipher_iv_length(self::LEGACY_CBC_CIPHER);
        if (strlen($decoded) <= $ivLength) {
            throw new RuntimeException('Слишком короткие зашифрованные данные.');
        }

        $iv = substr($decoded, 0, $ivLength);
        $cipherText = substr($decoded, $ivLength);

        $plainText = openssl_decrypt(
            $cipherText,
            self::LEGACY_CBC_CIPHER,
            $this->binaryKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($plainText === false) {
            throw new RuntimeException('Ошибка дешифрования: неверный APP_KEY или повреждённые данные.');
        }

        return $plainText;
    }
}
