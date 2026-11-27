<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('admission_year');
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->unsignedInteger('last_serial')->default(0);
            $table->timestamps();

            $table->unique(['admission_year', 'school_class_id'], 'student_sequences_year_class_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_sequences');
    }
};
