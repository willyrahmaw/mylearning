<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('education_level', 20)->nullable()->after('phone')->index();
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->string('education_level', 20)->nullable()->after('grade_level')->index();
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->string('education_level', 20)->default('all')->after('subject_type')->index();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->string('education_level', 20)->nullable()->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('education_level');
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropColumn('education_level');
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn('education_level');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('education_level');
        });
    }
};

