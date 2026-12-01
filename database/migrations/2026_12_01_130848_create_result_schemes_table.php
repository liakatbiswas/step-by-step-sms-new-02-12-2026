<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('result_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->string('scheme_name', 120);
            $table->string('scheme_name_bn', 120)->nullable();
            $table->boolean('is_annual_result')->default(false);
            $table->string('paper_evaluation_mode', 20)->default('separate'); // separate, combined
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_year_id', 'school_class_id', 'scheme_name'], 'result_schemes_unique_name');
        });

        Schema::create('result_scheme_exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('result_scheme_id')->constrained('result_schemes')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->decimal('weight_percent', 5, 2)->unsigned(); // Sum across scheme must equal 100.00
            $table->boolean('is_primary')->default(false); // Defines base full/pass marks for scaling
            $table->timestamps();

            $table->unique(['result_scheme_id', 'exam_id'], 'result_scheme_exams_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('result_scheme_exams');
        Schema::dropIfExists('result_schemes');
    }
};
