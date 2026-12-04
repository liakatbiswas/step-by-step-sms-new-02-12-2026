<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Pending = 'pending';
    case Selected = 'selected';
    case Rejected = 'rejected';
    case Admitted = 'admitted';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Selected => __('Selected'),
            self::Rejected => __('Rejected'),
            self::Admitted => __('Admitted'),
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
