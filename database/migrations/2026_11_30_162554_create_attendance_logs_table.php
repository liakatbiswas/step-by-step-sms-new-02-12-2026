<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendances')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->date('attendance_date');
            $table->string('old_status', 20);
            $table->string('new_status', 20);
            $table->string('old_remark', 255)->nullable();
            $table->string('new_remark', 255)->nullable();
            $table->string('reason', 500);
            $table->foreignId('corrected_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('corrected_at');
            $table->timestamps();

            $table->index(['classroom_id', 'attendance_date'], 'attendance_logs_classroom_date_idx');
            $table->index(['student_id', 'attendance_date'], 'attendance_logs_student_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_logs');
    }
};
