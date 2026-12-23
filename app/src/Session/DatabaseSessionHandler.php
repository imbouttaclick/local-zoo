<?php

declare(strict_types=1);

namespace App\Session;

use App\Log;
use App\Models\Session;
use Illuminate\Database\Capsule\Manager as Capsule;
use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;

final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    /** Пространство имён для pg_try_advisory_lock(namespace, key) — ASCII 'SESS' */
    private const PG_LOCK_NAMESPACE = 0x53455353;

    private int $lifetimeSeconds;
    private int $lockTimeoutSeconds;

    /** @var callable(): int */
    private $clock;

    private string $fallbackLockDir;
    private ?string $lockedSessionId = null;

    /** @var resource|null */
    private $fallbackLockHandle = null;

    /**
     * @param callable(): int|null $clock Источник текущего Unix-времени (удобно для тестов без sleep)
     */
    public function __construct(
        int $lifetimeSeconds = 3600,
        int $lockTimeoutSeconds = 5,
        ?callable $clock = null,
        ?string $fallbackLockDir = null
    ) {
        $this->lifetimeSeconds = max(1, $lifetimeSeconds);
        $this->lockTimeoutSeconds = max(0, $lockTimeoutSeconds);
        $this->clock = $clock ?? static fn (): int => time();
        $this->fallbackLockDir = $fallbackLockDir ?? (sys_get_temp_dir() . '/local_zoo_session_locks');
    }

    public function __destruct()
    {
        $this->releaseLock();
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        $this->releaseLock();
        return true;
    }

    public function validateId(string $id): bool
    {
        if (!$this->acquireLock($id)) {
            return false;
        }

        $session = Session::find($id);
        if ($session === null) {
            return false;
        }

        if ((int) $session->last_activity < ($this->now() - $this->lifetimeSeconds)) {
            Session::where('id', $id)->delete();
            return false;
        }

        return true;
    }

    public function read(string $id): string|false
    {
        if (!$this->acquireLock($id)) {
            return false;
        }

        $session = Session::find($id);
        if ($session === null) {
            return '';
        }

        if ((int) $session->last_activity < ($this->now() - $this->lifetimeSeconds)) {
            Session::where('id', $id)->delete();
            return '';
        }

        return (string) $session->payload;
    }

    public function write(string $id, string $data): bool
    {
        if (!$this->acquireLock($id)) {
            return false;
        }

        Session::updateOrCreate(
            ['id' => $id],
            [
                'payload'       => $data,
                'last_activity' => $this->now(),
            ]
        );

        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        if (!$this->acquireLock($id)) {
            return false;
        }

        $updated = Session::where('id', $id)->update([
            'last_activity' => $this->now(),
        ]);

        if ($updated === 0) {
            return $this->write($id, $data);
        }

        return true;
    }

    public function destroy(string $id): bool
    {
        Session::where('id', $id)->delete();

        if ($this->lockedSessionId === $id) {
            $this->releaseLock();
        }

        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $effectiveLifetime = $max_lifetime > 0 ? $max_lifetime : $this->lifetimeSeconds;
        $expiredBefore = $this->now() - $effectiveLifetime;

        try {
            return (int) Session::where('last_activity', '<', $expiredBefore)->delete();
        } catch (\Throwable $e) {
            Log::error('Session GC failed', ['exception' => $e->getMessage()]);
            return false;
        }
    }

    public function isLocked(?string $sessionId = null): bool
    {
        if ($sessionId === null) {
            return $this->lockedSessionId !== null;
        }

        return $this->lockedSessionId === $sessionId;
    }

    private function acquireLock(string $sessionId): bool
    {
        if ($this->lockedSessionId === $sessionId) {
            return true;
        }

        if ($this->lockedSessionId !== null) {
            $this->releaseLock();
        }

        $acquired = $this->isPostgresDriver()
            ? $this->acquirePostgresAdvisoryLock($sessionId)
            : $this->acquireFileLock($sessionId);

        if ($acquired) {
            $this->lockedSessionId = $sessionId;
        }

        return $acquired;
    }

    private function releaseLock(): void
    {
        if ($this->lockedSessionId === null) {
            return;
        }

        $sessionId = $this->lockedSessionId;
        $this->lockedSessionId = null;

        if ($this->isPostgresDriver()) {
            $this->releasePostgresAdvisoryLock($sessionId);
            return;
        }

        $this->releaseFileLock();
    }

    private function isPostgresDriver(): bool
    {
        try {
            return Capsule::connection()->getDriverName() === 'pgsql';
        } catch (\Throwable) {
            return false;
        }
    }

    private function postgresLockKey(string $sessionId): int
    {
        // Подписанный 32-битный int для pg_try_advisory_lock(int4, int4)
        $unpacked = unpack('l', hash('crc32b', $sessionId, true));
        return (int) ($unpacked[1] ?? 0);
    }

    private function acquirePostgresAdvisoryLock(string $sessionId): bool
    {
        $key = $this->postgresLockKey($sessionId);
        $deadline = microtime(true) + $this->lockTimeoutSeconds;

        do {
            $row = Capsule::selectOne(
                'SELECT pg_try_advisory_lock(?, ?) AS locked',
                [self::PG_LOCK_NAMESPACE, $key]
            );

            if ($row !== null && (bool) ($row->locked ?? false)) {
                return true;
            }

            if (microtime(true) >= $deadline) {
                Log::error('Session advisory lock timeout', ['session_id' => $sessionId]);
                return false;
            }

            usleep(50_000);
        } while (true);
    }

    private function releasePostgresAdvisoryLock(string $sessionId): void
    {
        try {
            Capsule::selectOne(
                'SELECT pg_advisory_unlock(?, ?)',
                [self::PG_LOCK_NAMESPACE, $this->postgresLockKey($sessionId)]
            );
        } catch (\Throwable) {
            // При обрыве соединения PostgreSQL автоматически снимает advisory lock
        }
    }

    private function acquireFileLock(string $sessionId): bool
    {
        if (!is_dir($this->fallbackLockDir)) {
            @mkdir($this->fallbackLockDir, 0777, true);
        }

        $lockFile = $this->fallbackLockDir . '/sess_' . sha1($sessionId) . '.lock';
        $handle = @fopen($lockFile, 'c+');
        if ($handle === false) {
            return false;
        }

        $deadline = microtime(true) + $this->lockTimeoutSeconds;

        do {
            if (flock($handle, LOCK_EX | LOCK_NB)) {
                $this->fallbackLockHandle = $handle;
                return true;
            }

            if (microtime(true) >= $deadline) {
                fclose($handle);
                return false;
            }

            usleep(25_000);
        } while (true);
    }

    private function releaseFileLock(): void
    {
        if (is_resource($this->fallbackLockHandle)) {
            @flock($this->fallbackLockHandle, LOCK_UN);
            @fclose($this->fallbackLockHandle);
        }

        $this->fallbackLockHandle = null;
    }

    private function now(): int
    {
        return ($this->clock)();
    }
}
