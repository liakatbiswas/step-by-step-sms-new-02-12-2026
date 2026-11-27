<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentSequence extends Model
{
    protected $table = 'student_sequences';

    protected $fillable = [
        'admission_year',
        'school_class_id',
        'last_serial',
    ];

    protected function casts(): array
    {
        return [
            'admission_year' => 'integer',
            'last_serial' => 'integer',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
