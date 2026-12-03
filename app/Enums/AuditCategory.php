<?php

namespace App\Enums;

enum AuditCategory: string
{
    case Account = 'account';
    case RolePermission = 'role_permission';
    case Password = 'password';
    case Admission = 'admission';
    case StudentInfo = 'student_info';
    case EnrollmentChange = 'enrollment_change';
    case AttendanceCorrection = 'attendance_correction';
    case ResultCorrection = 'result_correction';
    case ExceptionalPromotion = 'exceptional_promotion';

    public function label(): string
    {
        return match ($this) {
            self::Account => __('Account & Status'),
            self::RolePermission => __('Role & Permission'),
            self::Password => __('Password Event'),
            self::Admission => __('Admission & Capacity'),
            self::StudentInfo => __('Student Information'),
            self::EnrollmentChange => __('Roll / Transfer / Group'),
            self::AttendanceCorrection => __('Attendance Correction'),
            self::ResultCorrection => __('Published Result Correction'),
            self::ExceptionalPromotion => __('Exceptional Promotion'),
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Account => 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200',
            self::RolePermission => 'bg-purple-100 text-purple-800 dark:bg-purple-500/15 dark:text-purple-300',
            self::Password => 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300',
            self::Admission => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
            self::StudentInfo => 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-300',
            self::EnrollmentChange => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-300',
            self::AttendanceCorrection => 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300',
            self::ResultCorrection => 'bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-300',
            self::ExceptionalPromotion => 'bg-fuchsia-100 text-fuchsia-800 dark:bg-fuchsia-500/15 dark:text-fuchsia-300',
        };
    }
}
