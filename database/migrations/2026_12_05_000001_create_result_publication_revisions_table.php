<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('result_publication_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('result_publication_id')->constrained('result_publications')->cascadeOnDelete();
            $table->unsignedInteger('revision_number');
            $table->string('previous_status', 20);
            $table->foreignId('captured_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('captured_at');
            $table->string('reason', 500)->nullable();
            $table->json('snapshot');
            $table->timestamps();

            $table->unique(['result_publication_id', 'revision_number'], 'result_pub_revision_number_unique');
            $table->index(['result_publication_id', 'captured_at'], 'result_pub_revision_captured_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('result_publication_revisions');
    }
};
