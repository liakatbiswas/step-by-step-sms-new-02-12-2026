<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('target_academic_year_id')->nullable()->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('source_enrollment_id')->unique()->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('target_enrollment_id')->nullable()->unique()->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('result_publication_id')->nullable()->constrained('result_publications')->nullOnDelete();

            $table->string('decision', 30); // promoted, exceptional_promoted, retained, completed
            $table->boolean('is_exceptional')->default(false);
            $table->text('reason')->nullable();

            $table->boolean('capacity_override')->default(false);
            $table->text('capacity_override_reason')->nullable();

            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at');
            $table->timestamps();

            $table->index(['source_academic_year_id', 'decision']);
            $table->index(['target_academic_year_id', 'decision']);
            $table->index(['student_id', 'approved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
