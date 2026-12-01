<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('result_publication_id')->constrained('result_publications')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('academic_group', 30)->nullable();
            $table->unsignedInteger('class_roll_snapshot');
            $table->decimal('total_full_marks', 8, 2)->unsigned()->default(0);
            $table->decimal('compulsory_total_marks', 8, 2)->unsigned()->default(0);
            $table->decimal('total_marks', 8, 2)->unsigned()->default(0);
            $table->decimal('gpa_without_fourth', 4, 2)->unsigned()->default(0);
            $table->decimal('fourth_subject_bonus_gp', 4, 2)->unsigned()->default(0);
            $table->decimal('gpa', 4, 2)->unsigned()->default(0);
            $table->string('letter_grade', 5)->default('F');
            $table->boolean('is_passed')->default(false);
            $table->unsignedTinyInteger('failed_compulsory_count')->default(0);
            $table->unsignedInteger('merit_position')->nullable();
            $table->timestamps();

            $table->unique(['result_publication_id', 'student_id'], 'student_results_pub_student_unique');
            $table->index(
                ['result_publication_id', 'shift_id', 'academic_group', 'is_passed', 'gpa', 'total_marks'],
                'student_results_merit_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_results');
    }
};
