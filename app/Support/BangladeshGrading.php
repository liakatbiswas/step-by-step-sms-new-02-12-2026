<?php

namespace App\Support;

class BangladeshGrading
{
    /**
     * Single canonical rounding step for grade thresholds.
     * Callers must pass the raw percentage; the rounded value is only for display/storage.
     *
     * @return array{grade: string, point: float}
     */
    public static function fromPercentage(float $percentage): array
    {
        // Grade thresholds are evaluated against the unrounded percentage.
        // Rounding is reserved for presentation/storage, never for grade boundaries.
        return match (true) {
            $percentage >= 80.00 => ['grade' => 'A+', 'point' => 5.00],
            $percentage >= 70.00 => ['grade' => 'A',  'point' => 4.00],
            $percentage >= 60.00 => ['grade' => 'A-', 'point' => 3.50],
            $percentage >= 50.00 => ['grade' => 'B',  'point' => 3.00],
            $percentage >= 40.00 => ['grade' => 'C',  'point' => 2.00],
            $percentage >= 33.00 => ['grade' => 'D',  'point' => 1.00],
            default => ['grade' => 'F', 'point' => 0.00],
        };
    }

    /**
     * Standard NCTB / Bangladesh secondary grading scale for marksheet legends.
     *
     * @return array<int, array{range: string, letter: string, gp: string}>
     */
    public static function scale(): array
    {
        return [
            ['range' => '80 - 100', 'letter' => 'A+', 'gp' => '5.00'],
            ['range' => '70 - 79',  'letter' => 'A',  'gp' => '4.00'],
            ['range' => '60 - 69',  'letter' => 'A-', 'gp' => '3.50'],
            ['range' => '50 - 59',  'letter' => 'B',  'gp' => '3.00'],
            ['range' => '40 - 49',  'letter' => 'C',  'gp' => '2.00'],
            ['range' => '33 - 39',  'letter' => 'D',  'gp' => '1.00'],
            ['range' => '00 - 32',  'letter' => 'F',  'gp' => '0.00'],
        ];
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
