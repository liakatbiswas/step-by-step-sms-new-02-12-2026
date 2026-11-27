<?php

namespace App\Services;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentSequence;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class StudentIdGenerator
{
    /**
     * Format a permanent Student ID: NGHSYYYYGGSSSSS (e.g. NGHS20260600001).
     */
    public function format(int $admissionYear, SchoolClass $schoolClass, int $serial): string
    {
        return sprintf(
            'NGHS%04d%s%05d',
            $admissionYear,
            $schoolClass->studentIdClassCode(),
            $serial
        );
    }

    /**
     * Generate the next concurrency-safe permanent Student ID for a year + class.
     *
     * @return array{student_id: string, serial: int}
     */
    public function generateNext(int $admissionYear, SchoolClass $schoolClass): array
    {
        return DB::transaction(function () use ($admissionYear, $schoolClass): array {
            $sequence = StudentSequence::query()
                ->where('admission_year', $admissionYear)
                ->where('school_class_id', $schoolClass->id)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                try {
                    StudentSequence::create([
                        'admission_year' => $admissionYear,
                        'school_class_id' => $schoolClass->id,
                        'last_serial' => 0,
                    ]);
                } catch (QueryException) {
                    // Another concurrent request created the row first.
                }

                $sequence = StudentSequence::query()
                    ->where('admission_year', $admissionYear)
                    ->where('school_class_id', $schoolClass->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $nextSerial = $sequence->last_serial;

            do {
                $nextSerial++;
                $studentId = $this->format($admissionYear, $schoolClass, $nextSerial);
            } while (
                Student::query()
                    ->where('student_id', $studentId)
                    ->orWhere(function ($q) use ($admissionYear, $schoolClass, $nextSerial) {
                        $q->where('admission_year', $admissionYear)
                            ->where('admission_school_class_id', $schoolClass->id)
                            ->where('admission_serial', $nextSerial);
                    })
                    ->exists()
            );

            $sequence->update(['last_serial' => $nextSerial]);

            return [
                'student_id' => $studentId,
                'serial' => $nextSerial,
            ];
        });
    }
}
