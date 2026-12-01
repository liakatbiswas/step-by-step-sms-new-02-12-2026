<?php

namespace App\Enums;

enum ResultPublicationStatus: string
{
    case Calculated = 'calculated';
    case Approved = 'approved';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Calculated => __('Calculated (Draft Result)'),
            self::Approved => __('Approved (Ready to Publish)'),
            self::Published => __('Published'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Calculated => 'bg-amber-50 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
            self::Approved => 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
            self::Published => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
        };
    }
}
