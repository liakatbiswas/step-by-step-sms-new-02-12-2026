<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->foreignId('academic_subject_id')->constrained('academic_subjects')->restrictOnDelete();
            $table->decimal('written_full_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('written_pass_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('mcq_full_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('mcq_pass_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('practical_full_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('practical_pass_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('total_full_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('total_pass_marks', 6, 2)->unsigned()->default(0);
            $table->boolean('require_component_pass')->default(true);
            $table->timestamps();

            $table->unique(['exam_id', 'academic_subject_id'], 'exam_subjects_exam_academic_subject_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_subjects');
    }
};
