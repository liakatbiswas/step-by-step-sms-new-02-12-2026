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
            self::Promoted => 'bg-emerald-100 text-emerald-800',
            self::ExceptionalPromoted => 'bg-amber-100 text-amber-800',
            self::Retained => 'bg-rose-100 text-rose-800',
            self::Completed => 'bg-indigo-100 text-indigo-800',
        };
    }

    public function requiresTargetEnrollment(): bool
    {
        return $this !== self::Completed;
    }
}
