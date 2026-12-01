<?php

namespace App\Enums;

enum MarkEntryState: string
{
    case NotEntered = 'not_entered';
    case Absent = 'absent';
    case Scored = 'scored';

    public function label(): string
    {
        return match ($this) {
            self::NotEntered => __('Not Entered'),
            self::Absent => __('Absent'),
            self::Scored => __('Scored'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::NotEntered => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
            self::Absent => 'bg-rose-50 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300',
            self::Scored => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
        };
    }
}
