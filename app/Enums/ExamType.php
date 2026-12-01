<?php

namespace App\Enums;

enum ExamType: string
{
    case HalfYearly = 'half_yearly';
    case Annual = 'annual';
    case ClassTest = 'class_test';
    case ModelTest = 'model_test';
    case ClassTenSelection = 'class_10_selection';

    public function label(): string
    {
        return match ($this) {
            self::HalfYearly => __('Half-yearly Examination'),
            self::Annual => __('Annual Examination'),
            self::ClassTest => __('Class Test'),
            self::ModelTest => __('Model Test'),
            self::ClassTenSelection => __('Class 10 Selection Examination'),
        };
    }

    public function defaultNameTemplateEn(): string
    {
        return match ($this) {
            self::HalfYearly => 'Half-yearly Examination {year}',
            self::Annual => 'Annual Examination {year}',
            self::ClassTest => 'Class Test 1 ({year})',
            self::ModelTest => 'Model Test 1 ({year})',
            self::ClassTenSelection => 'Class 10 Selection Examination {year}',
        };
    }

    public function defaultNameTemplateBn(): string
    {
        return match ($this) {
            self::HalfYearly => 'অর্ধবার্ষিক পরীক্ষা {year_bn}',
            self::Annual => 'বার্ষিক পরীক্ষা {year_bn}',
            self::ClassTest => 'শ্রেণি পরীক্ষা ১ ({year_bn})',
            self::ModelTest => 'মডেল টেস্ট ১ ({year_bn})',
            self::ClassTenSelection => 'দশম শ্রেণির নির্বাচনি পরীক্ষা {year_bn}',
        };
    }

    public function allowsMultiplePerClassYear(): bool
    {
        return match ($this) {
            self::ClassTest, self::ModelTest => true,
            default => false,
        };
    }

    public function isClassTenOnly(): bool
    {
        return $this === self::ClassTenSelection;
    }
}
