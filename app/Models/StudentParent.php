<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentParent extends Model
{
    protected $table = 'student_parents';

    protected $fillable = [
        'student_id',
        'father_name_bn',
        'father_name_en',
        'father_phone',
        'father_nid',
        'father_email',
        'father_occupation',
        'father_education',
        'father_photo',
        'mother_name_bn',
        'mother_name_en',
        'mother_phone',
        'mother_nid',
        'mother_email',
        'mother_occupation',
        'mother_education',
        'mother_photo',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
