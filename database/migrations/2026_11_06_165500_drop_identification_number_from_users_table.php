<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'identification_number')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['identification_number']);
                $table->dropColumn('identification_number');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('identification_number', 50)->nullable()->unique();
        });
    }
};
