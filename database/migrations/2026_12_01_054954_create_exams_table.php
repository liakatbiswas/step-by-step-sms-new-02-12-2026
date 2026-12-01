<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->string('exam_type', 30);
            $table->string('exam_name', 120);
            $table->string('exam_name_bn', 120)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_mark_entry_open')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'school_class_id', 'exam_name'], 'exams_year_class_name_unique');
            $table->index(['academic_year_id', 'school_class_id', 'exam_type'], 'exams_year_class_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exams');
    }
};
