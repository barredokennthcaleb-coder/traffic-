<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;

/**
 * The office works on Philippine time and system timestamps are stored on the
 * same clock. Flipping this back to UTC without a data migration would make
 * every payment and audit stamp read eight hours off again.
 *
 * @internal
 */
final class AppTimezoneTest extends CIUnitTestCase
{
    public function testApplicationRunsOnPhilippineTime(): void
    {
        $this->assertSame('Asia/Manila', config('App')->appTimezone);
        $this->assertSame('Asia/Manila', date_default_timezone_get());
    }
}
