<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cron\Scheduler;
use PHPUnit\Framework\TestCase;

final class SchedulerTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/local_zoo_cron_test_' . uniqid('', true);
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            foreach (glob($this->tempDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->tempDir);
        }
    }

    public function testRunsDueTasksAndRespectsIntervals(): void
    {
        $runs = 0;
        $scheduler = new Scheduler($this->tempDir);
        $scheduler->everySeconds('sample_job', 300, static function () use (&$runs): array {
            $runs++;
            return ['ok' => true];
        });

        ob_start();
        $scheduler->runDueTasks(false);
        $scheduler->runDueTasks(false); // пропускается, т.к. интервал 300с не прошёл
        $scheduler->runDueTasks(true);  // force запускает принудительно
        ob_end_clean();

        $this->assertSame(2, $runs);
    }
}
