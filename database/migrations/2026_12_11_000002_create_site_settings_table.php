<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('school_name_en');
            $table->string('school_name_bn')->nullable();
            $table->string('ein')->nullable();
            $table->string('school_code')->nullable();
            $table->unsignedSmallInteger('established_year')->nullable();
            $table->text('tagline_en')->nullable();
            $table->text('tagline_bn')->nullable();
            $table->string('motto_en')->nullable();
            $table->string('motto_bn')->nullable();
            $table->string('footer_note_en')->nullable();
            $table->string('footer_note_bn')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->json('social_links')->nullable();
            $table->boolean('show_notice_board')->default(true);
            $table->boolean('show_contact_page')->default(true);
            $table->boolean('show_selected_list')->default(true);
            $table->boolean('show_online_admission')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
