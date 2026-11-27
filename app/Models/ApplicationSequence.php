<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationSequence extends Model
{
    protected $table = 'application_sequences';

    protected $fillable = [
        'year',
        'last_serial',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_serial' => 'integer',
        ];
    }
}
