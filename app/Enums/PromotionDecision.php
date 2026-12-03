<?php

namespace App\Enums;

enum PromotionDecision: string
{
    case Promoted = 'promoted';
    case ExceptionalPromoted = 'exceptional_promoted';
    case Retained = 'retained';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Promoted => __('Promoted'),
            self::ExceptionalPromoted => __('Exceptional Promotion'),
            self::Retained => __('Retained (Same Class)'),
            self::Completed => __('Completed (Graduated)'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Promoted => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
            self::ExceptionalPromoted => 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
            self::Retained => 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300',
            self::Completed => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300',
        };
    }

    public function requiresTargetEnrollment(): bool
    {
        return $this !== self::Completed;
    }
}
