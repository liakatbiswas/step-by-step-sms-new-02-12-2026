<?php

namespace App\Enums;

enum PaperEvaluationMode: string
{
    case Separate = 'separate';
    case Combined = 'combined';

    public function label(): string
    {
        return match ($this) {
            self::Separate => __('Separate (Evaluate 1st & 2nd Paper individually)'),
            self::Combined => __('Combined (Merge 1st & 2nd Paper by Paper Group)'),
        };
    }
}
