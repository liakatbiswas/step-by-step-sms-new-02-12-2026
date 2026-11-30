<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Absent = 'absent';
    case ApprovedLeave = 'approved_leave';

    public function label(): string
    {
        return match ($this) {
            self::Present => __('Present'),
            self::Absent => __('Absent'),
            self::ApprovedLeave => __('Approved Leave'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Present => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
            self::Absent => 'bg-rose-50 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
            self::ApprovedLeave => 'bg-amber-50 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
        };
    }
}
