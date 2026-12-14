<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Config;
use App\Crypto;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    protected function setUp(): void
    {
        Config::reset();
        putenv('APP_ENV=local');
        putenv('APP_KEY=your-secret-32-char-encryption-key');
    }

    protected function tearDown(): void
    {
        Config::reset();
    }

    public function testLoadsDefaultAndDecryptsEncryptedValues(): void
    {
        Config::boot(dirname(__DIR__, 2) . '/config', new Crypto('your-secret-32-char-encryption-key'));

        $this->assertSame('Trello Clone App', Config::get('app.name'));
        $this->assertTrue(Config::get('app.debug'));
        $this->assertSame('my_secret_token', Config::get('app.api_secret'));
        $this->assertSame('app_dev_password', Config::get('db.password'));
    }

    public function testReturnsDefaultForMissingKey(): void
    {
        Config::boot(dirname(__DIR__, 2) . '/config', new Crypto('your-secret-32-char-encryption-key'));

        $this->assertSame('fallback', Config::get('non.existent.key', 'fallback'));
    }

    public function testSetWithEncryptionDecryptsOnRead(): void
    {
        Config::boot(dirname(__DIR__, 2) . '/config', new Crypto('your-secret-32-char-encryption-key'));
        Config::set('integration.token', 'secret-token-42', encrypt: true);

        $this->assertSame('secret-token-42', Config::get('integration.token'));
    }
}
