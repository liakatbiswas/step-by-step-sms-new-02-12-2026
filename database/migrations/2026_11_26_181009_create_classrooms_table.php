<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->foreignId('section_id')->constrained('sections')->restrictOnDelete();
            $table->unsignedSmallInteger('capacity')->default(60);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(
                ['academic_year_id', 'school_class_id', 'shift_id', 'section_id'],
                'classrooms_unique_allocation'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classrooms');
    }
};
