<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mark_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained('exams')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->restrictOnDelete();
            $table->string('status', 20)->default('draft'); // draft, submitted, verified, approved
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'classroom_id', 'exam_subject_id'], 'mark_sheets_unique_scope');
            $table->index(['exam_id', 'status'], 'mark_sheets_exam_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mark_sheets');
    }
};
