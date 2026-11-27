<?php

namespace App\Enums;

enum AcademicGroup: string
{
    case Science = 'science';
    case Humanities = 'humanities';
    case BusinessStudies = 'business_studies';

    public function label(): string
    {
        return match ($this) {
            self::Science => __('Science'),
            self::Humanities => __('Humanities'),
            self::BusinessStudies => __('Business Studies'),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
