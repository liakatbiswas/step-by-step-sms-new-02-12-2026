<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->string('subject_name', 120);
            $table->string('subject_name_bn', 120)->nullable();
            $table->string('subject_code', 30)->unique();
            $table->unsignedTinyInteger('paper_number')->nullable(); // 1 or 2 for paired papers
            $table->string('paper_group_code', 40)->nullable()->index(); // e.g., BANGLA, ENGLISH
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
