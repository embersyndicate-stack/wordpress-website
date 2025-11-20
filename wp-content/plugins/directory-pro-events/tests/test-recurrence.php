<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
require_once dirname(__DIR__) . '/src/class-recurrence.php';

class RecurrenceTest extends TestCase {
    public function test_daily_count() {
        $occ = DPRO\Recurrence::expand('2025-01-01 10:00', 'FREQ=DAILY;COUNT=3');
        $this->assertCount(3, $occ);
    }
}
