<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->unsignedSmallInteger('class_roll')->nullable();
            $table->string('academic_group', 30)->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->date('enrolled_at');

            // Seat capacity override audit fields (Super Admin only)
            $table->boolean('is_capacity_override')->default(false);
            $table->text('capacity_override_reason')->nullable();
            $table->foreignId('capacity_override_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('capacity_override_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['classroom_id', 'class_roll'], 'enrollments_classroom_roll_unique');
            $table->index(['student_id', 'academic_year_id', 'status'], 'enrollments_student_year_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
