<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Config;
use App\Crypto;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    private const TEST_KEY = 'config-unit-test-key-0123456789abcdef';

    private string $tempConfigDir;

    protected function setUp(): void
    {
        Config::reset();

        $this->tempConfigDir = sys_get_temp_dir() . '/local_zoo_cfg_' . uniqid('', true);
        mkdir($this->tempConfigDir, 0777, true);

        $crypto = new Crypto(self::TEST_KEY);
        $encryptedSecret = $crypto->encrypt('unit_api_secret');
        $encryptedDbPassword = $crypto->encrypt('unit_db_password');

        file_put_contents(
            $this->tempConfigDir . '/default.php',
            "<?php\nreturn [\n"
            . "    'app' => ['name' => 'Trello Clone App', 'debug' => false],\n"
            . "    'db'  => ['host' => 'postgres', 'password' => 'plain'],\n"
            . "];\n"
        );

        file_put_contents(
            $this->tempConfigDir . '/testing.php',
            "<?php\nreturn [\n"
            . "    'app' => ['debug' => true, 'api_secret' => " . var_export($encryptedSecret, true) . "],\n"
            . "    'db'  => ['password' => " . var_export($encryptedDbPassword, true) . "],\n"
            . "];\n"
        );

        putenv('APP_ENV=testing');
        putenv('APP_KEY=' . self::TEST_KEY);
    }

    protected function tearDown(): void
    {
        Config::reset();

        if (is_dir($this->tempConfigDir)) {
            foreach (glob($this->tempConfigDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->tempConfigDir);
        }
    }

    public function testLoadsDefaultAndDecryptsEncryptedValues(): void
    {
        Config::boot($this->tempConfigDir, new Crypto(self::TEST_KEY));

        $this->assertSame('Trello Clone App', Config::get('app.name'));
        $this->assertTrue(Config::get('app.debug'));
        $this->assertSame('unit_api_secret', Config::get('app.api_secret'));
        $this->assertSame('unit_db_password', Config::get('db.password'));
    }

    public function testReturnsDefaultForMissingKey(): void
    {
        Config::boot($this->tempConfigDir, new Crypto(self::TEST_KEY));

        $this->assertSame('fallback', Config::get('non.existent.key', 'fallback'));
    }

    public function testSetWithEncryptionDecryptsOnRead(): void
    {
        Config::boot($this->tempConfigDir, new Crypto(self::TEST_KEY));
        Config::set('integration.token', 'secret-token-42', encrypt: true);

        $this->assertSame('secret-token-42', Config::get('integration.token'));
    }
}
