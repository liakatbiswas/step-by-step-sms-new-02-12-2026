<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->date('attendance_date');
            $table->string('status', 20); // present, absent, approved_leave
            $table->string('remark', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->nullable();
            $table->foreignId('last_corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_corrected_at')->nullable();
            $table->timestamps();

            // Strictly once per student per calendar day (no period attendance)
            $table->unique(['student_id', 'attendance_date'], 'attendances_student_date_unique');
            $table->index(['classroom_id', 'attendance_date'], 'attendances_classroom_date_idx');
            $table->index(['academic_year_id', 'attendance_date'], 'attendances_year_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
