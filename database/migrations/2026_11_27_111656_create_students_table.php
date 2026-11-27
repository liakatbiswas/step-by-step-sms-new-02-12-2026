<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('student_id', 25)->unique();
            $table->unsignedSmallInteger('admission_year');
            $table->foreignId('admission_school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->unsignedInteger('admission_serial');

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

            $table->string('status', 30)->default('studying')->index();
            $table->timestamp('admitted_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['admission_year', 'admission_school_class_id', 'admission_serial'],
                'students_unique_admission_serial'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
