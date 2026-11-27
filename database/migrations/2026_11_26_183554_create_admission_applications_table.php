<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_number', 30)->unique();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('preferred_shift_id')->constrained('shifts')->restrictOnDelete();
            $table->string('preferred_group', 30)->nullable();

            // Student information
            $table->string('student_name_bn', 150);
            $table->string('student_name_en', 150);
            $table->string('gender', 20);
            $table->date('date_of_birth');
            $table->string('religion', 30);
            $table->text('present_address');
            $table->text('permanent_address')->nullable();
            $table->string('birth_registration_no', 40)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->string('previous_school_name', 200)->nullable();
            $table->string('previous_class', 100)->nullable();

            // Primary guardian information
            $table->string('guardian_name', 150);
            $table->string('guardian_relation', 50);
            $table->string('guardian_phone', 20);
            $table->string('guardian_email', 150)->nullable();
            $table->string('guardian_occupation', 150)->nullable();
            $table->text('guardian_address')->nullable();

            $table->string('status', 30)->default('pending')->index();
            $table->timestamp('submitted_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
    }
};
