<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Crypto;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CryptoTest extends TestCase
{
    public function testEncryptAndDecryptRoundTrip(): void
    {
        $crypto = new Crypto('test-secret-key-1234567890');
        $plain = 'super_secret_db_password';

        $encrypted = $crypto->encrypt($plain);

        $this->assertTrue(Crypto::isEncrypted($encrypted));
        $this->assertStringStartsWith(Crypto::PREFIX, $encrypted);
        $this->assertNotSame($plain, $encrypted);
        $this->assertSame($plain, $crypto->decrypt($encrypted));
    }

    public function testRandomIvProducesDifferentCiphertext(): void
    {
        $crypto = new Crypto('test-secret-key-1234567890');

        $first = $crypto->encrypt('same-value');
        $second = $crypto->encrypt('same-value');

        $this->assertNotSame($first, $second);
        $this->assertSame('same-value', $crypto->decrypt($first));
        $this->assertSame('same-value', $crypto->decrypt($second));
    }

    public function testDecryptReturnsPlainTextUnchanged(): void
    {
        $crypto = new Crypto('test-secret-key-1234567890');

        $this->assertFalse(Crypto::isEncrypted('plain-value'));
        $this->assertSame('plain-value', $crypto->decrypt('plain-value'));
    }

    public function testDecryptWithWrongKeyThrowsException(): void
    {
        $cryptoA = new Crypto('key-alpha');
        $cryptoB = new Crypto('key-beta');

        $encrypted = $cryptoA->encrypt('classified');

        $this->expectException(RuntimeException::class);
        $cryptoB->decrypt($encrypted);
    }

    public function testEmptySecretKeyThrowsException(): void
    {
        $this->expectException(RuntimeException::class);
        new Crypto('');
    }
}
