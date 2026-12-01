<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mark_sheet_id')->constrained('mark_sheets')->restrictOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('entry_state', 20)->default('not_entered'); // not_entered, absent, scored
            $table->decimal('written_marks', 6, 2)->unsigned()->nullable();
            $table->decimal('mcq_marks', 6, 2)->unsigned()->nullable();
            $table->decimal('practical_marks', 6, 2)->unsigned()->nullable();
            $table->decimal('total_marks', 6, 2)->unsigned()->nullable();
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('entered_at')->nullable();
            $table->timestamps();

            // Prevents duplicate marks for the same student & exam subject even after classroom transfer
            $table->unique(['exam_id', 'exam_subject_id', 'student_id'], 'marks_exam_subject_student_unique');
            $table->index(['mark_sheet_id', 'entry_state'], 'marks_sheet_state_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marks');
    }
};
