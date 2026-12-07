<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('type', 50)->default('string');
            $table->string('group', 50)->default('general');
            $table->timestamps();
        });

        // Seed initial platform settings
        $defaults = [
            ['key' => 'platform_name', 'value' => 'Digital Learning Platform', 'type' => 'string', 'group' => 'general'],
            ['key' => 'platform_tagline', 'value' => 'Interactive Skill & Subject Mastery', 'type' => 'string', 'group' => 'general'],
            ['key' => 'support_email', 'value' => 'support@mylearning.sch.id', 'type' => 'string', 'group' => 'contact'],
            ['key' => 'support_whatsapp', 'value' => '081234567890', 'type' => 'string', 'group' => 'contact'],
            ['key' => 'allow_self_enrollment', 'value' => '1', 'type' => 'boolean', 'group' => 'academic'],
            ['key' => 'welcome_banner_text', 'value' => 'Selamat datang di ekosistem pembelajaran digital terintegrasi untuk umum.', 'type' => 'string', 'group' => 'general'],
        ];

        foreach ($defaults as $item) {
            DB::table('settings')->insert(array_merge($item, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};

