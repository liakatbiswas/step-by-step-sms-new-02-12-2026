<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Studying = 'studying';
    case Left = 'left';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Studying => __('Studying'),
            self::Left => __('Left / Transferred'),
            self::Completed => __('Completed Studies'),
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
