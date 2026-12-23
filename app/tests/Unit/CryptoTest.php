<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Crypto;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CryptoTest extends TestCase
{
    private const TEST_KEY = 'unit-test-secret-key-0123456789abcdef';

    public function testEncryptAndDecryptRoundTripUsesGcm(): void
    {
        $crypto = new Crypto(self::TEST_KEY);
        $plain = 'super_secret_db_password';

        $encrypted = $crypto->encrypt($plain);

        $this->assertTrue(Crypto::isEncrypted($encrypted));
        $this->assertStringStartsWith(Crypto::GCM_PREFIX, $encrypted);
        $this->assertNotSame($plain, $encrypted);
        $this->assertSame($plain, $crypto->decrypt($encrypted));
    }

    public function testRandomIvProducesDifferentCiphertext(): void
    {
        $crypto = new Crypto(self::TEST_KEY);

        $first = $crypto->encrypt('same-value');
        $second = $crypto->encrypt('same-value');

        $this->assertNotSame($first, $second);
        $this->assertSame('same-value', $crypto->decrypt($first));
        $this->assertSame('same-value', $crypto->decrypt($second));
    }

    public function testDecryptReturnsPlainTextUnchanged(): void
    {
        $crypto = new Crypto(self::TEST_KEY);

        $this->assertFalse(Crypto::isEncrypted('plain-value'));
        $this->assertSame('plain-value', $crypto->decrypt('plain-value'));
    }

    public function testDecryptDetectsTamperedCiphertext(): void
    {
        $crypto = new Crypto(self::TEST_KEY);
        $encrypted = $crypto->encrypt('integrity-protected-payload');

        $raw = base64_decode(substr($encrypted, strlen(Crypto::GCM_PREFIX)), true);
        $this->assertIsString($raw);
        $raw[strlen($raw) - 1] = chr(ord($raw[strlen($raw) - 1]) ^ 0xFF);
        $tampered = Crypto::GCM_PREFIX . base64_encode($raw);

        $this->expectException(RuntimeException::class);
        $crypto->decrypt($tampered);
    }

    public function testDecryptWithWrongKeyThrowsException(): void
    {
        $cryptoA = new Crypto('key-alpha-0123456789abcdef');
        $cryptoB = new Crypto('key-beta-0123456789abcdef!');

        $encrypted = $cryptoA->encrypt('classified');

        $this->expectException(RuntimeException::class);
        $cryptoB->decrypt($encrypted);
    }

    public function testDecryptSupportsLegacyCbcFormat(): void
    {
        $crypto = new Crypto(self::TEST_KEY);
        $binaryKey = hash('sha256', self::TEST_KEY, true);
        $iv = random_bytes(16);
        $cipherText = openssl_encrypt('legacy-secret', 'aes-256-cbc', $binaryKey, OPENSSL_RAW_DATA, $iv);
        $legacyPayload = Crypto::PREFIX . base64_encode($iv . $cipherText);

        $this->assertSame('legacy-secret', $crypto->decrypt($legacyPayload));
    }

    public function testShortOrEmptySecretKeyThrowsException(): void
    {
        $this->expectException(RuntimeException::class);
        new Crypto('too-short');
    }

    public function testGenerateKeyReturnsStrongHexString(): void
    {
        $key = Crypto::generateKey(32);

        $this->assertSame(64, strlen($key));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $key);
    }
}
