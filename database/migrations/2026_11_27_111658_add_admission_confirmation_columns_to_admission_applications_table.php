<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->foreignId('admitted_student_id')
                ->nullable()
                ->after('selected_published_at')
                ->constrained('students')
                ->nullOnDelete();

            $table->foreignId('admitted_by')
                ->nullable()
                ->after('admitted_student_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('admitted_at')
                ->nullable()
                ->after('admitted_by');
        });
    }

    public function down(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('admitted_student_id');
            $table->dropConstrainedForeignId('admitted_by');
            $table->dropColumn('admitted_at');
        });
    }
};
