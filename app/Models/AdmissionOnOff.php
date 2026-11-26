<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdmissionOnOff extends Model
{
    protected $table = 'admission_on_off';

    protected $fillable = [
        'is_on',
        'deadline',
    ];

    protected function casts(): array
    {
        return [
            'is_on' => 'boolean',
            'deadline' => 'datetime',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(
            ['id' => 1],
            ['is_on' => false, 'deadline' => null]
        );
    }

    public static function isOn(): bool
    {
        $settings = static::query()->find(1);

        return $settings !== null
            && $settings->is_on
            && ($settings->deadline === null || now()->lt($settings->deadline));
    }

    public function hasExpired(): bool
    {
        return $this->deadline !== null && now()->gte($this->deadline);
    }
}
