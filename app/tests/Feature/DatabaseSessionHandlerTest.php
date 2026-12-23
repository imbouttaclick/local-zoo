<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Session;
use App\Session\DatabaseSessionHandler;
use PHPUnit\Framework\Attributes\DataProvider;

final class DatabaseSessionHandlerTest extends FeatureTestCase
{
    private string $lockDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lockDir = sys_get_temp_dir() . '/local_zoo_sess_test_' . uniqid('', true);
        mkdir($this->lockDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->lockDir)) {
            foreach (glob($this->lockDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->lockDir);
        }
        parent::tearDown();
    }

    public function testWriteAndReadRoundTrip(): void
    {
        $now = 1_700_000_000;
        $handler = $this->makeHandler(3600, 1, static fn (): int => $now);

        $this->assertTrue($handler->write('sess_active', 'auth_user_id|i:5;'));
        $this->assertSame('auth_user_id|i:5;', $handler->read('sess_active'));
        $this->assertTrue($handler->close());
    }

    public function testReadReturnsEmptyAndPurgesExpiredSession(): void
    {
        $now = 1_700_000_000;
        $clock = static function () use (&$now): int {
            return $now;
        };

        $handler = $this->makeHandler(60, 1, $clock);
        $handler->write('sess_exp', 'old_payload');
        $handler->close();

        $now += 61;

        $this->assertSame('', $handler->read('sess_exp'));
        $this->assertNull(Session::find('sess_exp'));
        $handler->close();
    }

    public function testValidateIdAcceptsActiveAndRejectsUnknownOrExpired(): void
    {
        $now = 1_700_000_000;
        $clock = static function () use (&$now): int {
            return $now;
        };

        $handler = $this->makeHandler(120, 1, $clock);
        $this->assertFalse($handler->validateId('nonexistent'));
        $handler->close();

        $handler->write('sess_valid', 'data');
        $handler->close();

        $this->assertTrue($handler->validateId('sess_valid'));
        $handler->close();

        $now += 121;
        $this->assertFalse($handler->validateId('sess_valid'));
        $handler->close();
    }

    public function testUpdateTimestampRefreshesLastActivityWithoutModifyingPayload(): void
    {
        $now = 1_700_000_000;
        $clock = static function () use (&$now): int {
            return $now;
        };

        $handler = $this->makeHandler(3600, 1, $clock);
        $handler->write('sess_touch', 'original_payload');
        $handler->close();

        $now += 500;
        $this->assertTrue($handler->updateTimestamp('sess_touch', 'original_payload'));
        $handler->close();

        $record = Session::find('sess_touch');
        $this->assertNotNull($record);
        $this->assertSame('original_payload', $record->payload);
        $this->assertSame($now, (int) $record->last_activity);
    }

    public function testDestroyRemovesRecordAndReleasesLock(): void
    {
        $handler = $this->makeHandler(3600, 1);
        $handler->write('sess_del', 'payload');
        $this->assertTrue($handler->isLocked('sess_del'));

        $this->assertTrue($handler->destroy('sess_del'));
        $this->assertFalse($handler->isLocked('sess_del'));
        $this->assertNull(Session::find('sess_del'));
    }

    #[DataProvider('gcScenarioProvider')]
    public function testGcDeletesOnlyExpiredSessions(
        int $gcMaxLifetime,
        int $expectedDeleted,
        int $expectedRemaining
    ): void {
        $now = 1_700_005_000;
        Session::create(['id' => 'very_old', 'payload' => 'a', 'last_activity' => $now - 7200]);
        Session::create(['id' => 'medium', 'payload' => 'b', 'last_activity' => $now - 1800]);
        Session::create(['id' => 'fresh', 'payload' => 'c', 'last_activity' => $now - 60]);

        $handler = $this->makeHandler(3600, 1, static fn (): int => $now);
        $deleted = $handler->gc($gcMaxLifetime);

        $this->assertSame($expectedDeleted, $deleted);
        $this->assertSame($expectedRemaining, Session::count());
    }

    /** @return array<string, array{0: int, 1: int, 2: int}> */
    public static function gcScenarioProvider(): array
    {
        return [
            '1 hour TTL removes only very_old'    => [3600, 1, 2],
            '10 minute TTL removes old + medium'  => [600, 2, 1],
            '30 second TTL removes all 3'         => [30, 3, 0],
            'zero TTL falls back to handler 3600' => [0, 1, 2],
        ];
    }

    public function testExclusiveLockBlocksSecondHandlerUntilClose(): void
    {
        $now = 1_700_000_000;
        $clock = static fn (): int => $now;

        $firstHandler = $this->makeHandler(3600, 0, $clock);
        $secondHandler = $this->makeHandler(3600, 0, $clock);

        $this->assertTrue($firstHandler->write('sess_locked', 'v1'));
        $this->assertTrue($firstHandler->isLocked('sess_locked'));

        // Второй обработчик не может захватить блокировку с lockTimeout=0, пока первый держит лок
        $this->assertFalse($secondHandler->read('sess_locked'));
        $this->assertFalse($secondHandler->isLocked('sess_locked'));

        // После закрытия первого обработчика второй успешно получает лок и читает данные
        $firstHandler->close();
        $this->assertFalse($firstHandler->isLocked());
        $this->assertSame('v1', $secondHandler->read('sess_locked'));
        $this->assertTrue($secondHandler->isLocked('sess_locked'));

        $secondHandler->close();
    }

    private function makeHandler(
        int $lifetimeSeconds = 3600,
        int $lockTimeoutSeconds = 1,
        ?callable $clock = null
    ): DatabaseSessionHandler {
        return new DatabaseSessionHandler(
            $lifetimeSeconds,
            $lockTimeoutSeconds,
            $clock,
            $this->lockDir
        );
    }
}
