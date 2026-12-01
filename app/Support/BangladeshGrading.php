<?php

namespace App\Support;

class BangladeshGrading
{
    /**
     * @return array{grade: string, point: float}
     */
    public static function fromPercentage(float $percentage): array
    {
        $pct = round($percentage, 2);

        return match (true) {
            $pct >= 80.00 => ['grade' => 'A+', 'point' => 5.00],
            $pct >= 70.00 => ['grade' => 'A',  'point' => 4.00],
            $pct >= 60.00 => ['grade' => 'A-', 'point' => 3.50],
            $pct >= 50.00 => ['grade' => 'B',  'point' => 3.00],
            $pct >= 40.00 => ['grade' => 'C',  'point' => 2.00],
            $pct >= 33.00 => ['grade' => 'D',  'point' => 1.00],
            default => ['grade' => 'F', 'point' => 0.00],
        };
    }

    public static function letterGradeFromGpa(float $gpa, bool $isPassed): string
    {
        if (! $isPassed) {
            return 'F';
        }

        $g = round($gpa, 2);

        return match (true) {
            $g >= 5.00 => 'A+',
            $g >= 4.00 => 'A',
            $g >= 3.50 => 'A-',
            $g >= 3.00 => 'B',
            $g >= 2.00 => 'C',
            $g >= 1.00 => 'D',
            default => 'F',
        };
    }
}
