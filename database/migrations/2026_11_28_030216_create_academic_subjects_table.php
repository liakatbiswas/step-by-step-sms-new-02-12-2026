<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->string('academic_group', 30)->nullable(); // null = common for all groups
            $table->string('academic_group_key', 30)->default('all'); // enforces uniqueness in MySQL
            $table->boolean('is_compulsory')->default(true);
            $table->boolean('is_fourth_subject_eligible')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(
                ['academic_year_id', 'school_class_id', 'subject_id', 'academic_group_key'],
                'academic_subjects_unique_scope'
            );
            $table->index(['academic_year_id', 'school_class_id', 'academic_group'], 'academic_subjects_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_subjects');
    }
};
