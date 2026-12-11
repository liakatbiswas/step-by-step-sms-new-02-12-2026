<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table): void {
            $table->id();
            $table->string('label_en');
            $table->string('label_bn')->nullable();
            $table->string('person_name_en')->nullable();
            $table->string('person_name_bn')->nullable();
            $table->string('person_designation_en')->nullable();
            $table->string('person_designation_bn')->nullable();
            $table->text('address_en');
            $table->text('address_bn')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('office_hours_en')->nullable();
            $table->string('office_hours_bn')->nullable();
            $table->string('map_url')->nullable();
            $table->string('map_embed_url')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
