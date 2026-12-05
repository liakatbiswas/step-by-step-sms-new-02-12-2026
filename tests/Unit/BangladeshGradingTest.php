<?php

namespace Tests\\Unit;

use App\\Support\\BangladeshGrading;
use PHPUnit\\Framework\\TestCase;

class BangladeshGradingTest extends TestCase
{
    public function test_grade_thresholds_use_the_raw_percentage_without_rounding_up(): void
    {
        $this->assertSame('F', BangladeshGrading::fromPercentage(32.9967)['grade']);
        $this->assertSame('D', BangladeshGrading::fromPercentage(33.0)['grade']);
        $this->assertSame('A', BangladeshGrading::fromPercentage(79.9999)['grade']);
        $this->assertSame('A+', BangladeshGrading::fromPercentage(80.0)['grade']);
    }
}
