<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mark_correction_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('result_publication_id')->constrained('result_publications')->cascadeOnDelete();
            $table->foreignId('mark_id')->constrained('marks')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();

            $table->string('old_entry_state', 20);
            $table->string('new_entry_state', 20);

            $table->decimal('old_written_marks', 6, 2)->nullable();
            $table->decimal('new_written_marks', 6, 2)->nullable();
            $table->decimal('old_mcq_marks', 6, 2)->nullable();
            $table->decimal('new_mcq_marks', 6, 2)->nullable();
            $table->decimal('old_practical_marks', 6, 2)->nullable();
            $table->decimal('new_practical_marks', 6, 2)->nullable();
            $table->decimal('old_total_marks', 6, 2)->nullable();
            $table->decimal('new_total_marks', 6, 2)->nullable();

            $table->text('reason');
            $table->foreignId('corrected_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('corrected_at');
            $table->timestamps();

            $table->index(['result_publication_id', 'corrected_at']);
            $table->index(['student_id', 'corrected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mark_correction_logs');
    }
};
