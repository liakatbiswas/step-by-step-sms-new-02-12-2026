<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table): void {
            $table->id();
            $table->string('title_en');
            $table->string('title_bn')->nullable();
            $table->text('body_en');
            $table->text('body_bn')->nullable();
            $table->string('category_en')->nullable();
            $table->string('category_bn')->nullable();
            $table->string('pdf_path')->nullable();
            $table->date('published_date');
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'published_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notices');
    }
};
