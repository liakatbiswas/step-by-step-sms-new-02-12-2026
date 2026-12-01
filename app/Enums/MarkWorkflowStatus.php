<?php

namespace App\Enums;

enum MarkWorkflowStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Approved = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Submitted => __('Submitted'),
            self::Verified => __('Verified'),
            self::Approved => __('Approved'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
            self::Submitted => 'bg-amber-50 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
            self::Verified => 'bg-sky-50 text-sky-700 dark:bg-sky-900/40 dark:text-sky-300',
            self::Approved => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
        };
    }
}
