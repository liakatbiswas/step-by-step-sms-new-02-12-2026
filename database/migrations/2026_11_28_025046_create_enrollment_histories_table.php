<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollment_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('action_type', 40)->index();

            $table->foreignId('from_enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
            $table->foreignId('to_enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
            $table->foreignId('from_classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->foreignId('to_classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();

            $table->unsignedSmallInteger('from_roll')->nullable();
            $table->unsignedSmallInteger('to_roll')->nullable();
            $table->string('from_group', 30)->nullable();
            $table->string('to_group', 30)->nullable();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();

            $table->boolean('is_capacity_override')->default(false);
            $table->text('capacity_override_reason')->nullable();

            $table->date('effective_date');
            $table->text('reason');
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_histories');
    }
};
