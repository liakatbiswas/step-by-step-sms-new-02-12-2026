<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_result_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_result_id')->constrained('student_results')->cascadeOnDelete();
            $table->foreignId('academic_subject_id')->nullable()->constrained('academic_subjects')->restrictOnDelete();
            $table->string('subject_code_snapshot', 40);
            $table->string('subject_name_snapshot', 150);
            $table->string('subject_name_bn_snapshot', 150)->nullable();
            $table->string('paper_group_code', 40)->nullable();
            $table->boolean('is_combined_paper')->default(false);
            $table->boolean('is_fourth_subject')->default(false);
            $table->boolean('is_absent')->default(false);
            $table->decimal('full_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('pass_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('written_marks', 6, 2)->unsigned()->nullable();
            $table->decimal('mcq_marks', 6, 2)->unsigned()->nullable();
            $table->decimal('practical_marks', 6, 2)->unsigned()->nullable();
            $table->decimal('obtained_marks', 6, 2)->unsigned()->default(0);
            $table->decimal('percentage', 5, 2)->unsigned()->default(0);
            $table->string('letter_grade', 5)->default('F');
            $table->decimal('grade_point', 4, 2)->unsigned()->default(0);
            $table->boolean('is_passed')->default(false);
            $table->json('paper_breakdown')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_result_subjects');
    }
};
