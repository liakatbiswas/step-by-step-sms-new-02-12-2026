<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained('students')->cascadeOnDelete();

            $table->string('father_name_bn', 150)->nullable();
            $table->string('father_name_en', 150)->nullable();
            $table->string('father_phone', 20)->nullable();
            $table->string('father_nid', 30)->nullable();
            $table->string('father_email', 150)->nullable();
            $table->string('father_occupation', 150)->nullable();
            $table->string('father_education', 150)->nullable();
            $table->string('father_photo', 255)->nullable();

            $table->string('mother_name_bn', 150)->nullable();
            $table->string('mother_name_en', 150)->nullable();
            $table->string('mother_phone', 20)->nullable();
            $table->string('mother_nid', 30)->nullable();
            $table->string('mother_email', 150)->nullable();
            $table->string('mother_occupation', 150)->nullable();
            $table->string('mother_education', 150)->nullable();
            $table->string('mother_photo', 255)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_parents');
    }
};
