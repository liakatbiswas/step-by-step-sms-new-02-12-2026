<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('father_name_bn', 150)->nullable()->after('previous_class');
            $table->string('father_name_en', 150)->nullable()->after('father_name_bn');
            $table->string('father_phone', 20)->nullable()->after('father_name_en');
            $table->string('father_nid', 30)->nullable()->after('father_phone');
            $table->string('father_email', 150)->nullable()->after('father_nid');
            $table->string('father_occupation', 150)->nullable()->after('father_email');
            $table->string('father_education', 150)->nullable()->after('father_occupation');
            $table->string('father_photo', 255)->nullable()->after('father_education');

            $table->string('mother_name_bn', 150)->nullable()->after('father_photo');
            $table->string('mother_name_en', 150)->nullable()->after('mother_name_bn');
            $table->string('mother_phone', 20)->nullable()->after('mother_name_en');
            $table->string('mother_nid', 30)->nullable()->after('mother_phone');
            $table->string('mother_email', 150)->nullable()->after('mother_nid');
            $table->string('mother_occupation', 150)->nullable()->after('mother_email');
            $table->string('mother_education', 150)->nullable()->after('mother_occupation');
            $table->string('mother_photo', 255)->nullable()->after('mother_education');
        });
    }

    public function down(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropColumn([
                'father_name_bn',
                'father_name_en',
                'father_phone',
                'father_nid',
                'father_email',
                'father_occupation',
                'father_education',
                'father_photo',
                'mother_name_bn',
                'mother_name_en',
                'mother_phone',
                'mother_nid',
                'mother_email',
                'mother_occupation',
                'mother_education',
                'mother_photo',
            ]);
        });
    }
};
