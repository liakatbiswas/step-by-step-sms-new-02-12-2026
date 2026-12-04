<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Transferred = 'transferred';
    case Promoted = 'promoted';
    case Left = 'left';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('Active'),
            self::Transferred => __('Transferred'),
            self::Promoted => __('Promoted'),
            self::Left => __('Left'),
            self::Completed => __('Completed'),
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
