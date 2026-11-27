<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->foreignId('selected_shift_id')
                ->nullable()
                ->after('preferred_shift_id')
                ->constrained('shifts')
                ->restrictOnDelete();

            $table->string('selected_group', 30)
                ->nullable()
                ->after('preferred_group');

            $table->text('review_note')
                ->nullable()
                ->after('status');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->after('review_note')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')
                ->nullable()
                ->after('reviewed_by');

            $table->timestamp('selected_published_at')
                ->nullable()
                ->after('reviewed_at')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('selected_shift_id');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn([
                'selected_group',
                'review_note',
                'reviewed_at',
                'selected_published_at',
            ]);
        });
    }
};
