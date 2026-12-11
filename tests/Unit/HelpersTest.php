<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    public function test_lkr_formats_whole_rupees(): void
    {
        $this->assertSame('LKR 3,200', lkr(3200));
    }

    public function test_format_hour(): void
    {
        $this->assertSame('6:00 PM', format_hour(18));
        $this->assertSame('12:00 AM', format_hour(24));
    }
}
